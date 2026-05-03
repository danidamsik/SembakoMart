<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { XCircle } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import ErrorState from '@/Components/ErrorState.vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    purchase: { type: Object, required: true },
    canCancel: { type: Boolean, default: false },
});

const showCancelModal = ref(false);
const cancelForm = useForm({});
const rows = computed(() => props.purchase.items ?? []);

const columns = [
    { key: 'product', label: 'Produk' },
    { key: 'quantity', label: 'Qty', align: 'right' },
    { key: 'purchase_price', label: 'Harga Beli', align: 'right' },
    { key: 'subtotal', label: 'Subtotal', align: 'right' },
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

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value ?? 0));

const cancelPurchase = () => {
    cancelForm.post(route('purchases.cancel', props.purchase.id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
        },
    });
};
</script>

<template>
    <Head :title="purchase.purchase_code" />

    <AuthenticatedLayout
        :title="purchase.purchase_code"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Pembelian', href: '/purchases' },
            { label: purchase.purchase_code },
        ]"
    >
        <template #description>
            Detail pembelian dan snapshot harga beli item.
        </template>

        <template #actions>
            <AppButton href="/purchases" variant="secondary">Daftar Pembelian</AppButton>
            <AppButton v-if="canCancel" variant="danger" @click="showCancelModal = true">
                <XCircle class="h-4 w-4" aria-hidden="true" />
                Batalkan
            </AppButton>
        </template>

        <div class="grid gap-4 lg:grid-cols-[1fr_320px]">
            <div class="min-w-0 rounded-md border border-slate-200 bg-white p-6 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-sm text-slate-500">Supplier</p>
                        <p class="font-semibold text-slate-900">{{ purchase.supplier }}</p>
                    </div>
                    <Badge :variant="purchase.status">{{ statusLabels[purchase.status] }}</Badge>
                </div>

                <DataTable :columns="columns" :rows="rows">
                    <template #cell-quantity="{ row }">{{ formatNumber(row.quantity) }} {{ row.unit }}</template>
                    <template #cell-purchase_price="{ value }">{{ formatCurrency(value) }}</template>
                    <template #cell-subtotal="{ value }">{{ formatCurrency(value) }}</template>
                </DataTable>
            </div>

            <div class="space-y-4">
                <div class="rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900">Ringkasan</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Tanggal</dt>
                            <dd class="font-semibold text-slate-900">{{ purchase.purchase_date }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Dibuat oleh</dt>
                            <dd class="font-semibold text-slate-900">{{ purchase.user }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Subtotal</dt>
                            <dd class="font-semibold text-slate-900">{{ formatCurrency(purchase.subtotal) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Diskon</dt>
                            <dd class="font-semibold text-slate-900">{{ formatCurrency(purchase.discount) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-base">
                            <dt class="font-bold text-slate-700">Total</dt>
                            <dd class="font-bold text-slate-900">{{ formatCurrency(purchase.total_amount) }}</dd>
                        </div>
                    </dl>
                </div>

                <div v-if="purchase.notes" class="rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900">Catatan</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ purchase.notes }}</p>
                </div>
            </div>
        </div>

        <Modal :show="showCancelModal" max-width="md" @close="showCancelModal = false">
            <div class="p-6">
                <h2 class="text-lg font-bold text-slate-900">Batalkan pembelian</h2>
                <p class="mt-2 text-sm text-slate-600">
                    Pembelian {{ purchase.purchase_code }} akan dibatalkan. Untuk status completed, stok akan dikurangi lewat stock movement.
                </p>
                <ErrorState
                    v-if="cancelForm.errors.purchase"
                    class="mt-4"
                    title="Pembatalan ditolak"
                    :message="cancelForm.errors.purchase"
                />
                <div class="mt-6 flex justify-end gap-2">
                    <AppButton variant="secondary" :disabled="cancelForm.processing" @click="showCancelModal = false">Tutup</AppButton>
                    <AppButton variant="danger" :loading="cancelForm.processing" @click="cancelPurchase">Batalkan</AppButton>
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
