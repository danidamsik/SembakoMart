<script setup>
import { Head } from '@inertiajs/vue3';
import { Printer, RotateCcw, ShoppingCart } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';

defineProps({
    sale: { type: Object, required: true },
    store: { type: Object, required: true },
});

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

const printReceipt = () => {
    window.print();
};
</script>

<template>
    <Head :title="`Nota ${sale.sale_code}`" />

    <AuthenticatedLayout
        :title="`Nota ${sale.sale_code}`"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Cetak Nota', href: '/receipts' },
            { label: sale.sale_code },
        ]"
    >
        <template #description>
            Preview nota penjualan completed.
        </template>

        <template #actions>
            <AppButton href="/pos" variant="secondary" class="no-print">
                <ShoppingCart class="h-4 w-4" aria-hidden="true" />
                Transaksi Baru
            </AppButton>
            <AppButton href="/sales" variant="secondary" class="no-print">
                <RotateCcw class="h-4 w-4" aria-hidden="true" />
                Riwayat
            </AppButton>
            <AppButton class="no-print" @click="printReceipt">
                <Printer class="h-4 w-4" aria-hidden="true" />
                Cetak
            </AppButton>
        </template>

        <div class="receipt-page">
            <section class="receipt-paper">
                <header class="receipt-header">
                    <h2>{{ store.name }}</h2>
                    <p v-if="store.address">{{ store.address }}</p>
                    <p v-if="store.phone">Telp: {{ store.phone }}</p>
                </header>

                <div class="receipt-meta">
                    <div>
                        <span>Kode</span>
                        <strong>{{ sale.sale_code }}</strong>
                    </div>
                    <div>
                        <span>Tanggal</span>
                        <strong>{{ sale.sale_date }}</strong>
                    </div>
                    <div>
                        <span>Kasir</span>
                        <strong>{{ sale.user }}</strong>
                    </div>
                    <div>
                        <span>Customer</span>
                        <strong>{{ sale.customer }}</strong>
                    </div>
                </div>

                <table class="receipt-items">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th class="text-right">Qty</th>
                            <th class="text-right">Harga</th>
                            <th class="text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in sale.items" :key="item.id">
                            <td>
                                <strong>{{ item.product }}</strong>
                                <span v-if="item.discount > 0">Diskon {{ formatCurrency(item.discount) }}</span>
                            </td>
                            <td class="text-right">{{ formatNumber(item.quantity) }} {{ item.unit }}</td>
                            <td class="text-right">{{ formatCurrency(item.selling_price) }}</td>
                            <td class="text-right">{{ formatCurrency(item.subtotal) }}</td>
                        </tr>
                    </tbody>
                </table>

                <div class="receipt-total">
                    <div>
                        <span>Subtotal</span>
                        <strong>{{ formatCurrency(sale.subtotal) }}</strong>
                    </div>
                    <div>
                        <span>Diskon</span>
                        <strong>{{ formatCurrency(sale.discount) }}</strong>
                    </div>
                    <div class="grand-total">
                        <span>Total</span>
                        <strong>{{ formatCurrency(sale.total_amount) }}</strong>
                    </div>
                    <div>
                        <span>Bayar ({{ paymentLabels[sale.payment_method] }})</span>
                        <strong>{{ formatCurrency(sale.paid_amount) }}</strong>
                    </div>
                    <div>
                        <span>Kembalian</span>
                        <strong>{{ formatCurrency(sale.change_amount) }}</strong>
                    </div>
                </div>

                <footer class="receipt-footer">
                    <p v-if="store.footer">{{ store.footer }}</p>
                    <p>Simpan nota ini sebagai bukti transaksi.</p>
                </footer>
            </section>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.receipt-page {
    display: flex;
    justify-content: center;
}

.receipt-paper {
    width: min(100%, 420px);
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    background: #ffffff;
    padding: 18px;
    color: #0f172a;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace;
    font-size: 12px;
    line-height: 1.45;
}

.receipt-header {
    border-bottom: 1px dashed #94a3b8;
    padding-bottom: 12px;
    text-align: center;
}

.receipt-header h2 {
    font-size: 18px;
    font-weight: 800;
}

.receipt-header p,
.receipt-footer p {
    margin-top: 4px;
    color: #475569;
}

.receipt-meta {
    border-bottom: 1px dashed #94a3b8;
    padding: 12px 0;
}

.receipt-meta div,
.receipt-total div {
    display: flex;
    justify-content: space-between;
    gap: 16px;
}

.receipt-meta span,
.receipt-total span {
    color: #475569;
}

.receipt-items {
    width: 100%;
    border-bottom: 1px dashed #94a3b8;
    margin: 12px 0;
}

.receipt-items th {
    padding-bottom: 6px;
    color: #475569;
    font-weight: 700;
    text-align: left;
}

.receipt-items td {
    padding: 6px 0;
    vertical-align: top;
}

.receipt-items td span {
    display: block;
    color: #64748b;
    font-size: 11px;
}

.text-right {
    text-align: right;
}

.receipt-total {
    border-bottom: 1px dashed #94a3b8;
    padding-bottom: 12px;
}

.receipt-total div + div {
    margin-top: 5px;
}

.grand-total {
    border-top: 1px solid #cbd5e1;
    margin-top: 8px;
    padding-top: 8px;
    font-size: 14px;
}

.receipt-footer {
    padding-top: 12px;
    text-align: center;
}

@media print {
    @page {
        size: 80mm auto;
        margin: 6mm;
    }

    :global(body) {
        background: #ffffff !important;
    }

    :global(.no-print),
    :global(aside),
    :global(header),
    :global(nav),
    :global(.receipt-page ~ *) {
        display: none !important;
    }

    :global(main),
    :global(main > div),
    .receipt-page {
        display: block !important;
        margin: 0 !important;
        padding: 0 !important;
        max-width: none !important;
    }

    .receipt-paper {
        width: 100%;
        border: 0;
        border-radius: 0;
        padding: 0;
        box-shadow: none;
        font-size: 10px;
    }
}
</style>
