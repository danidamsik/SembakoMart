<script setup>
import ToastHost from '@/Components/ToastHost.vue';
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <ToastHost />

        <div class="grid min-h-screen lg:grid-cols-[1fr_440px]">
            <section class="hidden bg-primary-800 px-10 py-12 text-white lg:flex lg:flex-col lg:justify-between">
                <div>
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-md bg-white text-base font-bold text-primary-800">SM</span>
                        <div>
                            <p class="text-lg font-bold">SembakoMart</p>
                            <p class="text-sm text-primary-100">Management System</p>
                        </div>
                    </div>
                    <div class="mt-24 max-w-xl">
                        <p class="text-sm font-semibold uppercase tracking-wide text-amber-300">Toko sembako lebih rapi</p>
                        <h1 class="mt-4 text-4xl font-bold leading-tight">Pantau stok, catat transaksi, kelola usaha lebih praktis.</h1>
                        <p class="mt-5 text-base leading-7 text-primary-100">
                            Satu ruang kerja untuk produk, pembelian, penjualan, stok, dan laporan toko.
                        </p>
                    </div>
                </div>
                <p class="text-sm text-primary-100">Makassar · Asia/Makassar · IDR</p>
            </section>

            <section class="flex items-center justify-center px-4 py-8 sm:px-6">
                <div class="w-full max-w-md">
                    <div class="mb-8 lg:hidden">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 items-center justify-center rounded-md bg-primary-700 text-sm font-bold text-white">SM</span>
                            <div>
                                <p class="text-lg font-bold text-slate-900">SembakoMart</p>
                                <p class="text-sm text-slate-500">Management System</p>
                            </div>
                        </div>
                    </div>
                    <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
                        <slot />
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
