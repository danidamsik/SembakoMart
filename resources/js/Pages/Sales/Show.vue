<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import { FileText, Plus } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';

const props = defineProps({
    sale: { type: Object, required: true },
});

const rows = computed(() => props.sale.items ?? []);

const columns = [
    { key: 'product', label: 'Produk' },
    { key: 'quantity', label: 'Qty', align: 'right' },
    { key: 'selling_price', label: 'Harga Jual', align: 'right' },
    { key: 'discount', label: 'Diskon', align: 'right' },
    { key: 'subtotal', label: 'Subtotal', align: 'right' },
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

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value ?? 0));

</script>

<template>
    <Head :title="sale.sale_code" />

    <AuthenticatedLayout
        :title="sale.sale_code"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Penjualan', href: '/sales' },
            { label: sale.sale_code },
        ]"
    >
        <template #description>
            Detail penjualan, snapshot harga jual, pembayaran, dan kembalian.
        </template>

        <template #actions>
            <AppButton href="/pos">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Transaksi Baru
            </AppButton>
            <AppButton href="/sales" variant="secondary">Riwayat</AppButton>
            <AppButton v-if="sale.status === 'completed'" :href="route('sales.receipt', sale.id)" variant="secondary">
                <FileText class="h-4 w-4" aria-hidden="true" />
                Cetak Nota
            </AppButton>
        </template>

        <div class="grid gap-4 lg:grid-cols-[1fr_320px]">
            <div class="min-w-0 rounded-md border border-slate-200 bg-white p-6 shadow-sm">
                <div class="mb-4 flex justify-end">
                    <Badge :variant="sale.status">{{ statusLabels[sale.status] }}</Badge>
                </div>

                <DataTable :columns="columns" :rows="rows">
                    <template #cell-quantity="{ row }">{{ formatNumber(row.quantity) }} {{ row.unit }}</template>
                    <template #cell-selling_price="{ value }">{{ formatCurrency(value) }}</template>
                    <template #cell-discount="{ value }">{{ formatCurrency(value) }}</template>
                    <template #cell-subtotal="{ value }">{{ formatCurrency(value) }}</template>
                </DataTable>
            </div>

            <div class="space-y-4">
                <div class="rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900">Ringkasan</h2>
                    <dl class="mt-4 space-y-3 text-sm">
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Tanggal</dt>
                            <dd class="font-semibold text-slate-900">{{ sale.sale_date }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Kasir</dt>
                            <dd class="font-semibold text-slate-900">{{ sale.user }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Pembayaran</dt>
                            <dd class="font-semibold text-slate-900">{{ paymentLabels[sale.payment_method] }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Subtotal</dt>
                            <dd class="font-semibold text-slate-900">{{ formatCurrency(sale.subtotal) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Diskon</dt>
                            <dd class="font-semibold text-slate-900">{{ formatCurrency(sale.discount) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 border-t border-slate-200 pt-3 text-base">
                            <dt class="font-bold text-slate-700">Total</dt>
                            <dd class="font-bold text-slate-900">{{ formatCurrency(sale.total_amount) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Bayar</dt>
                            <dd class="font-semibold text-slate-900">{{ formatCurrency(sale.paid_amount) }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500">Kembalian</dt>
                            <dd class="font-semibold text-slate-900">{{ formatCurrency(sale.change_amount) }}</dd>
                        </div>
                    </dl>
                </div>

                <div v-if="sale.notes" class="rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-base font-bold text-slate-900">Catatan</h2>
                    <p class="mt-2 whitespace-pre-line text-sm text-slate-600">{{ sale.notes }}</p>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
