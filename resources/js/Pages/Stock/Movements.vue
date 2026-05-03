<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Plus, Search } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import DateInput from '@/Components/DateInput.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';

const props = defineProps({
    movements: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    products: { type: Array, default: () => [] },
    canAdjust: { type: Boolean, default: false },
});

const rows = computed(() => props.movements.data ?? []);
const filterForm = ref({
    product_id: props.filters.product_id ?? '',
    type: props.filters.type ?? '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

const columns = [
    { key: 'created_at', label: 'Tanggal' },
    { key: 'product', label: 'Produk' },
    { key: 'type', label: 'Tipe' },
    { key: 'quantity_in', label: 'Masuk', align: 'right' },
    { key: 'quantity_out', label: 'Keluar', align: 'right' },
    { key: 'stock_before', label: 'Sebelum', align: 'right' },
    { key: 'stock_after', label: 'Sesudah', align: 'right' },
    { key: 'user', label: 'User' },
    { key: 'notes', label: 'Catatan' },
];

const typeLabels = {
    purchase: 'Pembelian',
    sale: 'Penjualan',
    adjustment: 'Adjustment',
    cancel_purchase: 'Batal Pembelian',
    cancel_sale: 'Batal Penjualan',
};

const typeVariants = {
    purchase: 'success',
    sale: 'danger',
    adjustment: 'draft',
    cancel_purchase: 'neutral',
    cancel_sale: 'neutral',
};

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value ?? 0));

const applyFilters = () => {
    router.get('/stock/movements', filterForm.value, { preserveState: true, replace: true });
};

const resetFilters = () => {
    filterForm.value = { product_id: '', type: '', date_from: '', date_to: '' };
    router.get('/stock/movements', {}, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Riwayat Stok" />

    <AuthenticatedLayout
        title="Riwayat Stok"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Stok', href: '/stock' },
            { label: 'Riwayat Stok' },
        ]"
    >
        <template #description>
            Telusuri perubahan stok dari pembelian, penjualan, pembatalan, dan adjustment.
        </template>

        <template #actions>
            <AppButton href="/stock" variant="secondary">Stok Produk</AppButton>
            <AppButton v-if="canAdjust" href="/stock/adjustments/create">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Adjust Stok
            </AppButton>
        </template>

        <form class="mb-4 rounded-md border border-slate-200 bg-white p-4" @submit.prevent="applyFilters">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_180px_180px_180px_auto] lg:items-end">
                <FormField id="product_id" label="Produk">
                    <SelectInput
                        id="product_id"
                        v-model="filterForm.product_id"
                        :options="products.map((product) => ({ value: product.id, label: `${product.code} - ${product.name}` }))"
                        placeholder="Semua produk"
                    />
                </FormField>
                <FormField id="type" label="Tipe">
                    <SelectInput
                        id="type"
                        v-model="filterForm.type"
                        :options="Object.entries(typeLabels).map(([value, label]) => ({ value, label }))"
                        placeholder="Semua tipe"
                    />
                </FormField>
                <FormField id="date_from" label="Dari">
                    <DateInput id="date_from" v-model="filterForm.date_from" />
                </FormField>
                <FormField id="date_to" label="Sampai">
                    <DateInput id="date_to" v-model="filterForm.date_to" />
                </FormField>
                <div class="flex gap-2">
                    <AppButton type="submit">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        Filter
                    </AppButton>
                    <AppButton type="button" variant="secondary" @click="resetFilters">Reset</AppButton>
                </div>
            </div>
        </form>

        <DataTable v-if="rows.length" :columns="columns" :rows="rows">
            <template #cell-type="{ value }">
                <Badge :variant="typeVariants[value]">{{ typeLabels[value] ?? value }}</Badge>
            </template>
            <template #cell-quantity_in="{ row }">{{ formatNumber(row.quantity_in) }} {{ row.unit }}</template>
            <template #cell-quantity_out="{ row }">{{ formatNumber(row.quantity_out) }} {{ row.unit }}</template>
            <template #cell-stock_before="{ row }">{{ formatNumber(row.stock_before) }} {{ row.unit }}</template>
            <template #cell-stock_after="{ row }">{{ formatNumber(row.stock_after) }} {{ row.unit }}</template>
            <template #cell-notes="{ value }">
                <span class="block max-w-xs truncate" :title="value">{{ value || '-' }}</span>
            </template>
        </DataTable>

        <EmptyState
            v-else
            title="Belum ada riwayat stok"
            description="Stock movement akan tampil setelah ada perubahan stok."
        />

        <div class="mt-4">
            <Pagination :links="movements.links" />
        </div>
    </AuthenticatedLayout>
</template>
