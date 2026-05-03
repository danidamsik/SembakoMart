<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Eye, Search } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import DataTable from '@/Components/DataTable.vue';
import DateInput from '@/Components/DateInput.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import IconButton from '@/Components/IconButton.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    sales: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const rows = computed(() => props.sales.data ?? []);
const filterForm = ref({
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

const columns = [
    { key: 'sale_code', label: 'Kode' },
    { key: 'sale_date', label: 'Tanggal' },
    { key: 'customer', label: 'Customer' },
    { key: 'user', label: 'Kasir' },
    { key: 'items_count', label: 'Item', align: 'right' },
    { key: 'total_amount', label: 'Total', align: 'right' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value ?? 0));

const applyFilters = () => {
    router.get('/receipts', filterForm.value, { preserveState: true, replace: true });
};

const resetFilters = () => {
    filterForm.value = { date_from: '', date_to: '' };
    router.get('/receipts', {}, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Cetak Nota" />

    <AuthenticatedLayout
        title="Cetak Nota"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Cetak Nota' },
        ]"
    >
        <template #description>
            Pilih transaksi completed untuk melihat dan mencetak nota.
        </template>

        <form class="mb-4 rounded-md border border-slate-200 bg-white p-4" @submit.prevent="applyFilters">
            <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-[180px_180px_auto] md:items-end">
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
            <template #cell-total_amount="{ value }">{{ formatCurrency(value) }}</template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end">
                    <IconButton :href="route('sales.receipt', row.id)" label="Preview nota">
                        <Eye class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                </div>
            </template>
        </DataTable>

        <EmptyState
            v-else
            title="Belum ada nota"
            description="Nota tersedia untuk transaksi penjualan completed."
        />

        <div class="mt-4">
            <Pagination :links="sales.links" />
        </div>
    </AuthenticatedLayout>
</template>
