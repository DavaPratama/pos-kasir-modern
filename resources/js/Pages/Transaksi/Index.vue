<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, useForm } from "@inertiajs/vue3";
import { ref, computed, watch, onUnmounted } from "vue";
import { BrowserMultiFormatReader, NotFoundException } from "@zxing/library";
import axios from "axios";

// Bagian yang mungkin hilang sebelumnya
const props = defineProps({
    flash: Object, // Untuk menampilkan notifikasi
    errors: Object,
});

// State
const cart = ref([]);
const searchTerm = ref("");
const searchResults = ref([]);
const uangBayar = ref(0);
const isScanning = ref(false);
const videoRef = ref(null);
const codeReader = new BrowserMultiFormatReader();

// *** FUNGSI PENTING YANG MUNGKIN LUPA DITAMBAHKAN ***
const formatCurrency = (value) => {
    if (typeof value !== "number") {
        value = 0;
    }
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(value);
};

// *** 1. INPUT MANUAL DENGAN PENCARIAN REAL-TIME ***
watch(searchTerm, async (newVal) => {
    if (newVal.length > 1) {
        try {
            const response = await axios.get(
                route("transaksi.searchProducts", { term: newVal })
            );
            searchResults.value = response.data;
        } catch (error) {
            console.error("Gagal mencari produk:", error);
            searchResults.value = [];
        }
    } else {
        searchResults.value = [];
    }
});

const addToCart = (product) => {
    const existingItem = cart.value.find((item) => item.id === product.id);
    if (existingItem) {
        if (existingItem.kuantitas < product.jumlah_stok) {
            existingItem.kuantitas++;
        } else {
            alert("Stok tidak mencukupi!");
        }
    } else {
        cart.value.push({ ...product, kuantitas: 1 });
    }
    searchTerm.value = "";
    searchResults.value = [];
};

const removeFromCart = (productId) => {
    cart.value = cart.value.filter((item) => item.id !== productId);
};

const updateQuantity = (product, newQuantity) => {
    if (newQuantity <= 0) {
        removeFromCart(product.id);
    } else if (newQuantity > product.jumlah_stok) {
        alert("Stok tidak mencukupi!");
        const item = cart.value.find((p) => p.id === product.id);
        if (item) item.kuantitas = product.jumlah_stok; // Set ke maks stok
    } else {
        const item = cart.value.find((p) => p.id === product.id);
        if (item) item.kuantitas = newQuantity;
    }
};

// *** 2. PEMINDAIAN BARCODE VIA KAMERA ***
const startTransactionScan = async () => {
    isScanning.value = true;
    try {
        const devices = await codeReader.listVideoInputDevices();
        if (devices.length > 0) {
            codeReader.decodeFromInputVideoDevice(
                devices[0].deviceId,
                videoRef.value,
                (result, err) => {
                    if (result) {
                        stopTransactionScan();
                        handleScannedBarcode(result.getText());
                    }
                    if (err && !(err instanceof NotFoundException)) {
                        console.error("Barcode scan error:", err);
                    }
                }
            );
        } else {
            alert("Tidak ada kamera yang ditemukan.");
            isScanning.value = false;
        }
    } catch (err) {
        console.error("Gagal memulai kamera:", err);
        isScanning.value = false;
    }
};

const stopTransactionScan = () => {
    codeReader.reset();
    isScanning.value = false;
};

const handleScannedBarcode = async (kodeBarang) => {
    try {
        const response = await axios.get(
            route("transaksi.searchProducts", { term: kodeBarang })
        );
        if (response.data.length > 0) {
            addToCart(response.data[0]);
        } else {
            alert("Produk dengan barcode tersebut tidak ditemukan.");
        }
    } catch (error) {
        alert("Gagal mencari produk.");
    }
};

// Logika Keranjang & Pembayaran
const totalBelanja = computed(() => {
    return cart.value.reduce(
        (total, item) => total + item.harga_jual * item.kuantitas,
        0
    );
});

const uangKembali = computed(() => {
    const kembali = uangBayar.value - totalBelanja.value;
    return kembali >= 0 ? kembali : 0;
});

const form = useForm({
    cart: [],
    uang_bayar: 0,
});

const selesaikanTransaksi = () => {
    if (cart.value.length === 0) {
        alert("Keranjang masih kosong!");
        return;
    }
    if (uangBayar.value < totalBelanja.value) {
        alert("Uang bayar tidak mencukupi!");
        return;
    }
    form.cart = cart.value.map((item) => ({
        id: item.id,
        kuantitas: item.kuantitas,
    }));
    form.uang_bayar = uangBayar.value;

    form.post(route("transaksi.store"), {
        onSuccess: () => {
            cart.value = [];
            uangBayar.value = 0;
        },
        preserveScroll: true,
    });
};

onUnmounted(() => stopTransactionScan());
</script>

<template>
    <Head title="Transaksi" />
    <AuthenticatedLayout>
        <template #header>Halaman Transaksi</template>

        <div
            v-if="flash && flash.message"
            class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg"
            role="alert"
        >
            <span class="block sm:inline">{{ flash.message }}</span>
        </div>
        <div
            v-if="errors && errors.error"
            class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg"
            role="alert"
        >
            <span class="block sm:inline">{{ errors.error }}</span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white p-6 rounded-lg shadow">
                <div class="flex flex-col md:flex-row gap-4 mb-4">
                    <div class="relative flex-grow">
                        <input
                            type="text"
                            v-model="searchTerm"
                            placeholder="Ketik nama atau kode barang..."
                            class="w-full form-input rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        />
                        <div
                            v-if="searchResults.length > 0"
                            class="absolute z-10 w-full bg-white border rounded-b-lg mt-1 shadow-lg max-h-60 overflow-y-auto"
                        >
                            <a
                                v-for="product in searchResults"
                                :key="product.id"
                                @click.prevent="addToCart(product)"
                                class="block px-4 py-2 hover:bg-gray-100 cursor-pointer"
                            >
                                {{ product.nama_barang }} -
                                {{ formatCurrency(product.harga_jual) }} (Stok:
                                {{ product.jumlah_stok }})
                            </a>
                        </div>
                    </div>
                    <button
                        @click="startTransactionScan"
                        class="bg-green-500 hover:bg-green-600 text-white px-6 py-2 rounded-lg font-semibold flex items-center justify-center shadow transition duration-300"
                    >
                        Scan Barcode
                    </button>
                </div>

                <video
                    v-show="isScanning"
                    ref="videoRef"
                    class="w-full border bg-gray-200 rounded-lg mb-4"
                ></video>

                <div class="mt-6">
                    <h3 class="text-lg font-semibold mb-2 text-gray-700">
                        Keranjang Belanja
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-500">
                            <thead
                                class="text-xs text-gray-700 uppercase bg-gray-50"
                            >
                                <tr>
                                    <th scope="col" class="px-4 py-3">
                                        Produk
                                    </th>
                                    <th scope="col" class="px-4 py-3">
                                        Kuantitas
                                    </th>
                                    <th scope="col" class="px-4 py-3">
                                        Subtotal
                                    </th>
                                    <th scope="col" class="px-4 py-3">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="cart.length === 0">
                                    <td
                                        colspan="4"
                                        class="text-center py-10 text-gray-500"
                                    >
                                        Keranjang masih kosong.
                                    </td>
                                </tr>
                                <tr
                                    v-for="item in cart"
                                    :key="item.id"
                                    class="bg-white border-b hover:bg-gray-50"
                                >
                                    <td
                                        class="px-4 py-4 font-medium text-gray-900"
                                    >
                                        {{ item.nama_barang }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <input
                                            type="number"
                                            :value="item.kuantitas"
                                            @input="
                                                updateQuantity(
                                                    item,
                                                    parseInt(
                                                        $event.target.value
                                                    )
                                                )
                                            "
                                            class="w-20 form-input rounded-md border-gray-300 text-center"
                                            min="1"
                                            :max="item.jumlah_stok"
                                        />
                                    </td>
                                    <td class="px-4 py-4">
                                        {{
                                            formatCurrency(
                                                item.harga_jual * item.kuantitas
                                            )
                                        }}
                                    </td>
                                    <td class="px-4 py-4">
                                        <button
                                            @click="removeFromCart(item.id)"
                                            class="text-red-500 hover:text-red-700"
                                        >
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="bg-white p-6 rounded-lg shadow h-fit sticky top-6">
                <h3 class="text-xl font-semibold mb-4 text-gray-800">
                    Pembayaran
                </h3>
                <div class="space-y-4">
                    <div>
                        <label class="text-sm font-medium text-gray-500"
                            >Total Belanja</label
                        >
                        <div class="text-4xl font-bold text-blue-600">
                            {{ formatCurrency(totalBelanja) }}
                        </div>
                    </div>
                    <div>
                        <label
                            for="uangBayar"
                            class="text-sm font-medium text-gray-500"
                            >Jumlah Uang Bayar</label
                        >
                        <input
                            id="uangBayar"
                            type="number"
                            v-model.number="uangBayar"
                            class="w-full form-input text-2xl rounded-lg border-gray-300 mt-1"
                            placeholder="0"
                        />
                    </div>
                    <div>
                        <label class="text-sm font-medium text-gray-500"
                            >Uang Kembali</label
                        >
                        <div class="text-3xl font-bold text-gray-700">
                            {{ formatCurrency(uangKembali) }}
                        </div>
                    </div>
                </div>
                <button
                    @click="selesaikanTransaksi"
                    :disabled="
                        form.processing ||
                        cart.length === 0 ||
                        uangBayar < totalBelanja
                    "
                    class="w-full bg-blue-600 text-white font-bold py-3 rounded-lg mt-6 hover:bg-blue-700 transition duration-300 disabled:bg-blue-300 disabled:cursor-not-allowed"
                >
                    {{
                        form.processing
                            ? "Memproses..."
                            : "Selesaikan Transaksi"
                    }}
                </button>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
