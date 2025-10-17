<script setup>
import { Link } from "@inertiajs/vue3";
// Import ikon jika perlu, contoh:
// import { HomeIcon, ShoppingCartIcon, ArchiveBoxIcon, ArrowLeftOnRectangleIcon } from '@heroicons/vue/24/outline';
</script>

<template>
    <div class="flex h-screen bg-gray-100">
        <aside class="w-64 flex-shrink-0 bg-gray-800 text-white flex flex-col">
            <div
                class="h-16 flex items-center justify-center text-2xl font-bold"
            >
                POS Kasir
            </div>
            <nav class="flex-1 px-2 py-4 space-y-2">
                <Link
                    :href="route('dashboard')"
                    :class="{ 'bg-gray-900': route().current('dashboard') }"
                    class="flex items-center px-4 py-2 rounded-md hover:bg-gray-700"
                >
                    Dashboard
                </Link>
                <Link
                    :href="route('transaksi.index')"
                    :class="{
                        'bg-gray-900': route().current('transaksi.index'),
                    }"
                    class="flex items-center px-4 py-2 rounded-md hover:bg-gray-700"
                >
                    Transaksi
                </Link>
                <Link
                    :href="route('stok.index')"
                    :class="{ 'bg-gray-900': route().current('stok.index') }"
                    class="flex items-center px-4 py-2 rounded-md hover:bg-gray-700"
                >
                    Stok Barang
                </Link>
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="w-full text-left flex items-center px-4 py-2 rounded-md hover:bg-gray-700"
                >
                    Logout
                </Link>
            </nav>
        </aside>

        <div class="flex-1 flex flex-col overflow-hidden">
            <header class="bg-white shadow-sm">
                <div class="max-w-7xl mx-auto py-4 px-4 sm:px-6 lg:px-8">
                    <h1 class="text-xl font-semibold text-gray-800">
                        <slot name="header" />
                    </h1>
                </div>
            </header>
            <main
                class="flex-1 overflow-x-hidden overflow-y-auto bg-gray-100 p-6"
            >
                <slot />
            </main>
        </div>
    </div>
</template>
