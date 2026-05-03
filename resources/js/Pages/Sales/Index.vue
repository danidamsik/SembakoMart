<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Eye, Plus, Search } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import DateInput from '@/Components/DateInput.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import IconButton from '@/Components/IconButton.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';

const props = defineProps({
    sales: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
});

const rows = computed(() => props.sales.data ?? []);
const filterForm = ref({
    payment_method: props.filters.payment_method ?? '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

const columns = [
    { key: 'sale_code', label: 'Kode' },
    { key: 'sale_date', label: 'Tanggal' },
    { key: 'user', label: 'Kasir' },
    { key: 'items_count', label: 'Item', align: 'right' },
    { key: 'total_amount', label: 'Total', align: 'right' },
    { key: 'payment_method', label: 'Bayar' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const statusLabels = {
    completed: 'Completed',
};

const paymentLabels = {
    cash: 'Cash',
    transfer: 'Transfer',
    qris: 'QRIS',
    other: 'Other',
};

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value ?? 0));

const applyFilters = () => {
    router.get('/sales', filterForm.value, { preserveState: true, replace: true });
};

const resetFilters = () => {
    filterForm.value = { payment_method: '', date_from: '', date_to: '' };
    router.get('/sales', {}, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Penjualan" />

    <AuthenticatedLayout
        title="Penjualan"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Penjualan' },
        ]"
    >
        <template #description>
            Riwayat transaksi penjualan.
        </template>

        <template #actions>
            <AppButton href="/pos">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Transaksi Baru
            </AppButton>
        </template>

        <form class="mb-4 rounded-md border border-slate-200 bg-white p-4" @submit.prevent="applyFilters">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[170px_170px_170px_auto] lg:items-end">
                <FormField id="payment_method" label="Pembayaran">
                    <SelectInput
                        id="payment_method"
                        v-model="filterForm.payment_method"
                        :options="Object.entries(paymentLabels).map(([value, label]) => ({ value, label }))"
                        placeholder="Semua metode"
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
            <template #cell-total_amount="{ value }">{{ formatCurrency(value) }}</template>
            <template #cell-payment_method="{ value }">{{ paymentLabels[value] }}</template>
            <template #cell-status="{ value }">
                <Badge :variant="value">{{ statusLabels[value] }}</Badge>
            </template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-2">
                    <IconButton :href="route('sales.show', row.id)" label="Lihat penjualan">
                        <Eye class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                </div>
            </template>
        </DataTable>

        <EmptyState
            v-else
            title="Belum ada penjualan"
            description="Transaksi dari halaman POS akan tampil di sini."
            action-label="Transaksi Baru"
            action-href="/pos"
        />

        <div class="mt-4">
            <Pagination :links="sales.links" />
        </div>
    </AuthenticatedLayout>
</template>
