<script setup>
import { computed, onMounted, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import {
    BarChart3,
    Boxes,
    ClipboardList,
    Package,
    ShoppingCart,
    TrendingUp,
    Wallet,
} from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import EmptyState from '@/Components/EmptyState.vue';
import LoadingState from '@/Components/LoadingState.vue';

const props = defineProps({
    dashboard: {
        type: Object,
        required: true,
    },
});

const loadingSummary = ref(true);

onMounted(() => {
    window.requestAnimationFrame(() => {
        loadingSummary.value = false;
    });
});

const icons = {
    products: Package,
    active_products: Package,
    low_stock: Boxes,
    sales_today: ShoppingCart,
    transactions_today: ShoppingCart,
    purchases_month: ClipboardList,
    expenses_month: Wallet,
    estimated_profit: TrendingUp,
};

const lowStockColumns = [
    { key: 'code', label: 'Kode' },
    { key: 'name', label: 'Produk' },
    { key: 'category', label: 'Kategori' },
    { key: 'stock', label: 'Stok', align: 'right' },
    { key: 'status', label: 'Status' },
];

const transactionColumns = [
    { key: 'code', label: 'Kode' },
    { key: 'date', label: 'Tanggal' },
    { key: 'cashier', label: 'Kasir' },
    { key: 'total', label: 'Total', align: 'right' },
    { key: 'status', label: 'Status' },
];

const maxChartValue = computed(() => Math.max(
    1,
    ...props.dashboard.chart.flatMap((item) => [Number(item.sales), Number(item.purchases)]),
));

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value ?? 0));

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value ?? 0));

const formatValue = (card) => card.format === 'currency'
    ? formatCurrency(card.value)
    : formatNumber(card.value);
</script>

<template>
    <Head :title="dashboard.title" />

    <AuthenticatedLayout :title="dashboard.title">
        <template #description>
            {{ dashboard.description }}
        </template>

        <LoadingState v-if="loadingSummary" :rows="2" />
        <div v-else class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <div
                v-for="card in dashboard.summary"
                :key="card.key"
                class="rounded-md border border-slate-200 bg-white p-5 shadow-sm"
            >
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-500">{{ card.label }}</p>
                        <p class="mt-2 text-2xl font-bold tabular-nums text-slate-900">{{ formatValue(card) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ card.meta }}</p>
                    </div>
                    <div class="rounded-md bg-primary-50 p-2 text-primary-700">
                        <component :is="icons[card.key] ?? BarChart3" class="h-5 w-5" aria-hidden="true" />
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_minmax(0,400px)]">
            <section class="min-w-0">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Produk Perlu Perhatian</h2>
                    <Badge variant="low-stock">{{ dashboard.lowStockProducts.length }} item</Badge>
                </div>

                <DataTable
                    v-if="dashboard.lowStockProducts.length"
                    :columns="lowStockColumns"
                    :rows="dashboard.lowStockProducts"
                >
                    <template #cell-stock="{ row }">
                        {{ formatNumber(row.stock) }} {{ row.unit }}
                    </template>
                    <template #cell-status="{ value }">
                        <Badge :variant="value === 'Habis' ? 'out' : 'low-stock'">{{ value }}</Badge>
                    </template>
                </DataTable>

                <EmptyState
                    v-else
                    title="Stok masih aman"
                    description="Produk stok menipis akan muncul di sini."
                >
                    <template #icon>
                        <Boxes class="h-5 w-5" aria-hidden="true" />
                    </template>
                </EmptyState>
            </section>

            <aside class="min-w-0 space-y-6">
                <section v-if="dashboard.chart.length">
                    <h2 class="mb-3 text-lg font-bold text-slate-900">Grafik Ringkas</h2>
                    <div class="space-y-3 rounded-md border border-slate-200 bg-white p-4 shadow-sm">
                        <div v-for="item in dashboard.chart" :key="item.label">
                            <div class="mb-1 flex items-center justify-between text-xs font-semibold text-slate-500">
                                <span>{{ item.label }}</span>
                                <span>{{ formatCurrency(item.sales) }}</span>
                            </div>
                            <div class="grid h-3 grid-cols-1 gap-1 overflow-hidden rounded-full bg-slate-100">
                                <div
                                    class="rounded-full bg-primary-700"
                                    :style="{ width: `${Math.max(2, (Number(item.sales) / maxChartValue) * 100)}%` }"
                                />
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-slate-100">
                                <div
                                    class="h-2 rounded-full bg-amber-500"
                                    :style="{ width: `${Math.max(2, (Number(item.purchases) / maxChartValue) * 100)}%` }"
                                />
                            </div>
                        </div>
                    </div>
                </section>

                <section v-if="dashboard.recentTransactions.length">
                    <h2 class="mb-3 text-lg font-bold text-slate-900">Transaksi Terbaru</h2>
                    <DataTable :columns="transactionColumns" :rows="dashboard.recentTransactions" class="[&_th]:text-[11px] [&_td]:text-xs">
                        <template #cell-total="{ value }">
                            {{ formatCurrency(value) }}
                        </template>
                        <template #cell-status="{ value }">
                            <Badge :variant="value">{{ value }}</Badge>
                        </template>
                    </DataTable>
                </section>

                <EmptyState
                    v-else
                    title="Belum ada transaksi terbaru"
                    description="Transaksi akan tampil setelah penjualan dibuat."
                >
                    <template #icon>
                        <ShoppingCart class="h-5 w-5" aria-hidden="true" />
                    </template>
                </EmptyState>
            </aside>
        </div>
    </AuthenticatedLayout>
</template>
