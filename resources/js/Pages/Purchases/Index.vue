<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Eye, Plus, Search, XCircle } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import DateInput from '@/Components/DateInput.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ErrorState from '@/Components/ErrorState.vue';
import FormField from '@/Components/FormField.vue';
import IconButton from '@/Components/IconButton.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';

const props = defineProps({
    purchases: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    suppliers: { type: Array, default: () => [] },
    draftOnly: { type: Boolean, default: false },
    canCancel: { type: Boolean, default: false },
    canComplete: { type: Boolean, default: false },
});

const title = computed(() => (props.draftOnly ? 'Draft Pembelian' : 'Pembelian'));
const rows = computed(() => props.purchases.data ?? []);
const selectedPurchase = ref(null);
const cancelForm = useForm({});
const filterForm = ref({
    status: props.filters.status ?? '',
    supplier_id: props.filters.supplier_id ?? '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});

const columns = [
    { key: 'purchase_code', label: 'Kode' },
    { key: 'purchase_date', label: 'Tanggal' },
    { key: 'supplier', label: 'Supplier' },
    { key: 'items_count', label: 'Item', align: 'right' },
    { key: 'total_amount', label: 'Total', align: 'right' },
    { key: 'status', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const statusLabels = {
    draft: 'Draft',
    completed: 'Completed',
    cancelled: 'Cancelled',
};

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value ?? 0));

const applyFilters = () => {
    router.get(props.draftOnly ? '/purchases/drafts' : '/purchases', filterForm.value, { preserveState: true, replace: true });
};

const resetFilters = () => {
    filterForm.value = { status: '', supplier_id: '', date_from: '', date_to: '' };
    router.get(props.draftOnly ? '/purchases/drafts' : '/purchases', {}, { preserveState: true, replace: true });
};

const confirmCancel = (purchase) => {
    selectedPurchase.value = purchase;
    cancelForm.clearErrors();
};

const cancelPurchase = () => {
    cancelForm.post(route('purchases.cancel', selectedPurchase.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedPurchase.value = null;
        },
    });
};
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
            Catat draft pembelian atau pembelian completed yang langsung menambah stok.
        </template>

        <template #actions>
            <AppButton href="/purchases/create">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Buat Pembelian
            </AppButton>
        </template>

        <form class="mb-4 rounded-md border border-slate-200 bg-white p-4" @submit.prevent="applyFilters">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-[180px_1fr_170px_170px_auto] lg:items-end">
                <FormField v-if="!draftOnly" id="status" label="Status">
                    <SelectInput
                        id="status"
                        v-model="filterForm.status"
                        :options="Object.entries(statusLabels).map(([value, label]) => ({ value, label }))"
                        placeholder="Semua status"
                    />
                </FormField>
                <FormField id="supplier_id" label="Supplier">
                    <SelectInput
                        id="supplier_id"
                        v-model="filterForm.supplier_id"
                        :options="suppliers.map((supplier) => ({ value: supplier.id, label: supplier.name }))"
                        placeholder="Semua supplier"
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
            <template #cell-status="{ value }">
                <Badge :variant="value">{{ statusLabels[value] }}</Badge>
            </template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-2">
                    <IconButton :href="route('purchases.show', row.id)" label="Lihat pembelian">
                        <Eye class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                    <IconButton
                        v-if="canCancel && row.status !== 'cancelled'"
                        label="Batalkan pembelian"
                        variant="danger"
                        @click="confirmCancel(row)"
                    >
                        <XCircle class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                </div>
            </template>
        </DataTable>

        <EmptyState
            v-else
            :title="draftOnly ? 'Belum ada draft pembelian' : 'Belum ada pembelian'"
            description="Transaksi pembelian akan tampil setelah dibuat."
            action-label="Buat Pembelian"
            action-href="/purchases/create"
        />

        <div class="mt-4">
            <Pagination :links="purchases.links" />
        </div>

        <Modal :show="Boolean(selectedPurchase)" max-width="md" @close="selectedPurchase = null">
            <div class="p-6">
                <h2 class="text-lg font-bold text-slate-900">Batalkan pembelian</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Pembelian <span class="font-semibold text-slate-900">{{ selectedPurchase?.purchase_code }}</span> akan dibatalkan.
                    Jika statusnya completed, stok akan dikurangi melalui stock movement.
                </p>
                <ErrorState
                    v-if="cancelForm.errors.purchase"
                    class="mt-4"
                    title="Pembatalan ditolak"
                    :message="cancelForm.errors.purchase"
                />
                <div class="mt-6 flex justify-end gap-2">
                    <AppButton variant="secondary" :disabled="cancelForm.processing" @click="selectedPurchase = null">Tutup</AppButton>
                    <AppButton variant="danger" :loading="cancelForm.processing" @click="cancelPurchase">Batalkan</AppButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
