<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link, useForm, router } from "@inertiajs/vue3";
import { ref, watch, onUnmounted } from "vue";
import { BrowserMultiFormatReader, NotFoundException } from "@zxing/library";
import debounce from "lodash/debounce";

const props = defineProps({
    products: Object,
    filters: Object,
    flash: Object,
});

// State untuk Modal dan Form
const showModal = ref(false);
const isEditing = ref(false);
const form = useForm({
    id: null,
    nama_barang: "",
    kode_barang: "",
    harga_jual: 0,
    jumlah_stok: 0,
    stok_minimum: 5,
});

// State untuk Pencarian
const searchTerm = ref(props.filters.search || "");

// State untuk Barcode Scanner
const videoRef = ref(null);
const isScanning = ref(false);
const codeReader = new BrowserMultiFormatReader();

// Fungsi untuk format mata uang
const formatCurrency = (value) => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(value);
};

// Fungsi untuk membuka modal (baik untuk 'tambah' maupun 'edit')
const openModal = (product = null) => {
    if (product) {
        isEditing.value = true;
        form.id = product.id;
        form.nama_barang = product.nama_barang;
        form.kode_barang = product.kode_barang;
        form.harga_jual = product.harga_jual;
        form.jumlah_stok = product.jumlah_stok;
        form.stok_minimum = product.stok_minimum;
    } else {
        isEditing.value = false;
        form.reset(); // Reset form untuk produk baru
    }
    showModal.value = true;
};

const closeModal = () => {
    showModal.value = false;
    stopScan(); // Pastikan scanner mati saat modal ditutup
    form.reset();
    form.clearErrors();
};

// Fungsi untuk submit form (create atau update)
const submitForm = () => {
    const options = {
        onSuccess: () => closeModal(),
    };

    if (isEditing.value) {
        form.put(route("stok.update", form.id), options);
    } else {
        form.post(route("stok.store"), options);
    }
};

// Fungsi untuk menghapus produk dengan konfirmasi
const deleteProduct = (product) => {
    if (
        confirm(`Apakah Anda yakin ingin menghapus "${product.nama_barang}"?`)
    ) {
        router.delete(route("stok.destroy", product.id), {
            preserveScroll: true,
        });
    }
};

// *** LOGIKA PEMINDAI BARCODE ***
const startScan = async () => {
    isScanning.value = true;
    try {
        const videoInputDevices = await codeReader.listVideoInputDevices();
        if (videoInputDevices.length > 0) {
            codeReader.decodeFromInputVideoDevice(
                videoInputDevices[0].deviceId,
                videoRef.value,
                (result, err) => {
                    if (result) {
                        form.kode_barang = result.getText();
                        stopScan();
                    }
                    if (err && !(err instanceof NotFoundException)) {
                        console.error("Barcode scan error:", err);
                    }
                }
            );
        } else {
            alert("Tidak ada perangkat kamera yang ditemukan.");
            isScanning.value = false;
        }
    } catch (error) {
        console.error("Error saat memulai scanner:", error);
        alert(
            "Gagal memulai kamera. Pastikan Anda memberikan izin akses kamera."
        );
        isScanning.value = false;
    }
};

const stopScan = () => {
    codeReader.reset();
    isScanning.value = false;
};

// *** LOGIKA PENCARIAN DENGAN DEBOUNCE ***
watch(
    searchTerm,
    debounce((value) => {
        router.get(
            route("stok.index"),
            { search: value },
            {
                preserveState: true,
                replace: true,
            }
        );
    }, 300)
); // Delay 300ms sebelum request dikirim

onUnmounted(() => {
    stopScan(); // Pastikan scanner berhenti jika komponen di-unmount
});
</script>

<template>
    <Head title="Stok Barang" />
    <AuthenticatedLayout>
        <template #header>Manajemen Stok Barang</template>

        <div class="bg-white p-6 rounded-lg shadow-md">
            <div
                class="flex flex-col md:flex-row justify-between items-center mb-4 gap-4"
            >
                <button
                    @click="openModal()"
                    class="w-full md:w-auto bg-blue-600 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded-lg shadow transition duration-300"
                >
                    + Tambah Produk
                </button>
                <input
                    v-model="searchTerm"
                    type="text"
                    placeholder="Cari nama atau kode barang..."
                    class="form-input w-full md:w-1/3 rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                />
            </div>

            <div
                v-if="flash.message"
                class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative"
                role="alert"
            >
                <span class="block sm:inline">{{ flash.message }}</span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-gray-500">
                    <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3">Nama Barang</th>
                            <th scope="col" class="px-6 py-3">Kode Barang</th>
                            <th scope="col" class="px-6 py-3">Harga Jual</th>
                            <th scope="col" class="px-6 py-3">Stok</th>
                            <th scope="col" class="px-6 py-3 text-center">
                                Aksi
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="product in products.data"
                            :key="product.id"
                            class="bg-white border-b hover:bg-gray-50"
                            :class="{
                                'bg-red-100 hover:bg-red-200 text-red-900 font-semibold':
                                    product.jumlah_stok <= product.stok_minimum,
                            }"
                        >
                            <td
                                class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap"
                                :class="{
                                    'text-red-900':
                                        product.jumlah_stok <=
                                        product.stok_minimum,
                                }"
                            >
                                {{ product.nama_barang }}
                            </td>
                            <td class="px-6 py-4">
                                {{ product.kode_barang || "-" }}
                            </td>
                            <td class="px-6 py-4">
                                {{ formatCurrency(product.harga_jual) }}
                            </td>
                            <td class="px-6 py-4">{{ product.jumlah_stok }}</td>
                            <td class="px-6 py-4 text-center">
                                <button
                                    @click="openModal(product)"
                                    class="font-medium text-indigo-600 hover:text-indigo-900 mr-4"
                                >
                                    Edit
                                </button>
                                <button
                                    @click="deleteProduct(product)"
                                    class="font-medium text-red-600 hover:text-red-900"
                                >
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="products.data.length === 0">
                            <td
                                colspan="5"
                                class="px-6 py-4 text-center text-gray-500"
                            >
                                Tidak ada data produk.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="products.links.length > 3" class="mt-4 flex justify-end">
                <div class="flex flex-wrap -mb-1">
                    <template v-for="(link, key) in products.links" :key="key">
                        <div
                            v-if="link.url === null"
                            class="mr-1 mb-1 px-4 py-3 text-sm leading-4 text-gray-400 border rounded"
                            v-html="link.label"
                        />
                        <Link
                            v-else
                            class="mr-1 mb-1 px-4 py-3 text-sm leading-4 border rounded hover:bg-white focus:border-indigo-500 focus:text-indigo-500"
                            :class="{ 'bg-blue-600 text-white': link.active }"
                            :href="link.url"
                            v-html="link.label"
                            preserve-scroll
                        />
                    </template>
                </div>
            </div>
        </div>

        <div
            v-if="showModal"
            @click.self="closeModal"
            class="fixed inset-0 z-50 bg-black bg-opacity-50 flex items-center justify-center p-4"
        >
            <div class="bg-white rounded-lg shadow-xl w-full max-w-lg">
                <form @submit.prevent="submitForm" class="p-6">
                    <h2 class="text-xl font-bold mb-4">
                        {{ isEditing ? "Edit Produk" : "Tambah Produk Baru" }}
                    </h2>
                    <div class="space-y-4">
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700"
                                >Nama Barang</label
                            >
                            <input
                                v-model="form.nama_barang"
                                type="text"
                                class="mt-1 block w-full form-input rounded-md"
                                required
                            />
                            <div
                                v-if="form.errors.nama_barang"
                                class="text-red-500 text-sm mt-1"
                            >
                                {{ form.errors.nama_barang }}
                            </div>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700"
                                >Kode Barang (Barcode)</label
                            >
                            <div class="flex items-center space-x-2 mt-1">
                                <input
                                    v-model="form.kode_barang"
                                    type="text"
                                    class="flex-grow form-input rounded-md"
                                />
                                <button
                                    @click.prevent="startScan"
                                    type="button"
                                    class="bg-indigo-600 text-white px-3 py-2 rounded-md hover:bg-indigo-700"
                                >
                                    Scan
                                </button>
                            </div>
                            <div
                                v-if="form.errors.kode_barang"
                                class="text-red-500 text-sm mt-1"
                            >
                                {{ form.errors.kode_barang }}
                            </div>
                        </div>
                        <video
                            ref="videoRef"
                            class="w-full border bg-gray-200 rounded-md"
                            :class="{ hidden: !isScanning }"
                        ></video>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700"
                                    >Harga Jual</label
                                >
                                <input
                                    v-model.number="form.harga_jual"
                                    type="number"
                                    min="0"
                                    class="mt-1 block w-full form-input rounded-md"
                                    required
                                />
                                <div
                                    v-if="form.errors.harga_jual"
                                    class="text-red-500 text-sm mt-1"
                                >
                                    {{ form.errors.harga_jual }}
                                </div>
                            </div>
                            <div>
                                <label
                                    class="block text-sm font-medium text-gray-700"
                                    >Jumlah Stok</label
                                >
                                <input
                                    v-model.number="form.jumlah_stok"
                                    type="number"
                                    min="0"
                                    class="mt-1 block w-full form-input rounded-md"
                                    required
                                />
                                <div
                                    v-if="form.errors.jumlah_stok"
                                    class="text-red-500 text-sm mt-1"
                                >
                                    {{ form.errors.jumlah_stok }}
                                </div>
                            </div>
                        </div>
                        <div>
                            <label
                                class="block text-sm font-medium text-gray-700"
                                >Stok Minimum (Peringatan)</label
                            >
                            <input
                                v-model.number="form.stok_minimum"
                                type="number"
                                min="0"
                                class="mt-1 block w-full form-input rounded-md"
                                required
                            />
                            <div
                                v-if="form.errors.stok_minimum"
                                class="text-red-500 text-sm mt-1"
                            >
                                {{ form.errors.stok_minimum }}
                            </div>
                        </div>
                    </div>
                    <div class="flex justify-end space-x-4 mt-6">
                        <button
                            @click="closeModal"
                            type="button"
                            class="bg-gray-200 text-gray-800 px-4 py-2 rounded-md hover:bg-gray-300"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="bg-blue-600 text-white px-4 py-2 rounded-md hover:bg-blue-700 disabled:bg-blue-300"
                        >
                            {{ form.processing ? "Menyimpan..." : "Simpan" }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
