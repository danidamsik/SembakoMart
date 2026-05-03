<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { ClipboardList, Plus, Search } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    products: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    categories: { type: Array, default: () => [] },
    lowOnly: { type: Boolean, default: false },
    canAdjust: { type: Boolean, default: false },
});

const title = computed(() => (props.lowOnly ? 'Stok Menipis' : 'Stok Produk'));
const rows = computed(() => props.products.data ?? []);
const filterForm = ref({
    search: props.filters.search ?? '',
    category_id: props.filters.category_id ?? '',
    stock_status: props.filters.stock_status ?? '',
});

let debounceTimer = null;
watch(filterForm, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get(props.lowOnly ? '/stock/low' : '/stock', filterForm.value, { preserveState: true, replace: true });
    }, 300);
}, { deep: true });

const columns = [
    { key: 'code', label: 'Kode' },
    { key: 'name', label: 'Produk' },
    { key: 'category', label: 'Kategori' },
    { key: 'stock', label: 'Stok', align: 'right' },
    { key: 'low_stock_threshold', label: 'Batas Min.', align: 'right' },
    { key: 'stock_status', label: 'Status Stok' },
    { key: 'is_active', label: 'Status Produk' },
];

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value ?? 0));
</script>

<template>
    <Head :title="title" />

    <AuthenticatedLayout
        :title="title"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: title },
        ]"
    >
        <template #description>
            {{ lowOnly ? 'Produk dengan stok kurang dari atau sama dengan batas minimum.' : 'Pantau stok tersedia, batas minimum, dan status aktif produk.' }}
        </template>

        <template #actions>
            <AppButton href="/stock/movements" variant="secondary">
                <ClipboardList class="h-4 w-4" aria-hidden="true" />
                Riwayat Stok
            </AppButton>
            <AppButton v-if="!lowOnly" href="/stock/low" variant="secondary">Stok Menipis</AppButton>
            <AppButton v-else href="/stock" variant="secondary">Semua Stok</AppButton>
            <AppButton v-if="canAdjust" href="/stock/adjustments/create">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Adjust Stok
            </AppButton>
        </template>

        <div class="mb-4 grid gap-3 rounded-md border border-slate-200 bg-white p-4 sm:grid-cols-2 md:grid-cols-[1fr_220px_180px]">
            <div class="relative">
                <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" aria-hidden="true" />
                <TextInput v-model="filterForm.search" class="block w-full pl-9" placeholder="Cari kode atau nama produk" />
            </div>
            <SelectInput
                v-model="filterForm.category_id"
                :options="categories.map((category) => ({ value: category.id, label: category.name }))"
                placeholder="Semua kategori"
            />
            <SelectInput
                v-if="!lowOnly"
                v-model="filterForm.stock_status"
                :options="[
                    { value: 'safe', label: 'Aman' },
                    { value: 'low', label: 'Menipis' },
                    { value: 'out', label: 'Habis' },
                ]"
                placeholder="Semua stok"
            />
        </div>

        <DataTable v-if="rows.length" :columns="columns" :rows="rows">
            <template #cell-stock="{ row }">{{ formatNumber(row.stock) }} {{ row.unit }}</template>
            <template #cell-low_stock_threshold="{ row }">{{ formatNumber(row.low_stock_threshold) }} {{ row.unit }}</template>
            <template #cell-stock_status="{ value }">
                <Badge :variant="value === 'Aman' ? 'safe' : (value === 'Habis' ? 'out' : 'low-stock')">{{ value }}</Badge>
            </template>
            <template #cell-is_active="{ value }">
                <Badge :variant="value ? 'active' : 'inactive'">{{ value ? 'Active' : 'Inactive' }}</Badge>
            </template>
        </DataTable>

        <EmptyState
            v-else
            :title="lowOnly ? 'Tidak ada stok menipis' : 'Belum ada stok produk'"
            :description="lowOnly ? 'Produk stok menipis atau habis akan tampil di sini.' : 'Produk akan tampil setelah data produk dibuat.'"
        />

        <div class="mt-4">
            <Pagination :links="products.links" />
        </div>
    </AuthenticatedLayout>
</template>
