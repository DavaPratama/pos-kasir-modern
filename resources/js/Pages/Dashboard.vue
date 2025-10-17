<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head } from "@inertiajs/vue3";
import { Bar } from "vue-chartjs";
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale,
} from "chart.js";

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale
);

const props = defineProps({
    summary: Object,
    produkStokMenipis: Array,
    salesChartData: Object,
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat("id-ID", {
        style: "currency",
        currency: "IDR",
        minimumFractionDigits: 0,
    }).format(value);
};

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
};
</script>

<template>
    <Head title="Dashboard" />
    <AuthenticatedLayout>
        <template #header>Dashboard</template>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-gray-500 text-sm font-medium">
                    Total Transaksi (Hari Ini)
                </h3>
                <p class="text-3xl font-semibold text-gray-800">
                    {{ summary.totalTransaksi }}
                </p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-gray-500 text-sm font-medium">
                    Total Pendapatan (Hari Ini)
                </h3>
                <p class="text-3xl font-semibold text-gray-800">
                    {{ formatCurrency(summary.totalPendapatan) }}
                </p>
            </div>
            <div class="bg-white p-6 rounded-lg shadow">
                <h3 class="text-gray-500 text-sm font-medium">
                    Item Terjual (Hari Ini)
                </h3>
                <p class="text-3xl font-semibold text-gray-800">
                    {{ summary.itemTerjual }}
                </p>
            </div>
        </div>

        <div
            v-if="produkStokMenipis.length > 0"
            class="mb-6 bg-yellow-100 border-l-4 border-yellow-500 text-yellow-700 p-4 rounded-md"
            role="alert"
        >
            <p class="font-bold">Peringatan Stok!</p>
            <p>
                Produk berikut memiliki stok yang menipis:
                {{ produkStokMenipis.map((p) => p.nama_barang).join(", ") }}.
            </p>
        </div>

        <div class="bg-white p-6 rounded-lg shadow">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">
                Grafik Penjualan 7 Hari Terakhir
            </h3>
            <div class="h-96">
                <Bar :data="salesChartData" :options="chartOptions" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
