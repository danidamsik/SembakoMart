<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Head } from '@inertiajs/vue3';
import { Chart, registerables } from 'chart.js';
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

Chart.register(...registerables);

const props = defineProps({
    dashboard: {
        type: Object,
        required: true,
    },
});

const loadingSummary = ref(true);
const chartCanvas = ref(null);
const chartInstance = ref(null);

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

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value ?? 0));

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value ?? 0));

const formatValue = (card) => card.format === 'currency'
    ? formatCurrency(card.value)
    : formatNumber(card.value);

const formatCompactCurrency = (value) => {
    const amount = Number(value ?? 0);

    if (amount === 0) {
        return 'Rp 0';
    }

    return `Rp ${new Intl.NumberFormat('id-ID', {
        notation: 'compact',
        maximumFractionDigits: 1,
    }).format(amount)}`;
};

const chartData = computed(() => ({
    labels: props.dashboard.chart.map((item) => item.label),
    sales: props.dashboard.chart.map((item) => Number(item.sales ?? 0)),
    purchases: props.dashboard.chart.map((item) => Number(item.purchases ?? 0)),
}));

const renderChart = async () => {
    await nextTick();

    chartInstance.value?.destroy();
    chartInstance.value = null;

    if (!chartCanvas.value || !props.dashboard.chart.length) {
        return;
    }

    chartInstance.value = new Chart(chartCanvas.value, {
        type: 'line',
        data: {
            labels: chartData.value.labels,
            datasets: [
                {
                    label: 'Penjualan',
                    data: chartData.value.sales,
                    borderColor: '#047857',
                    backgroundColor: 'rgba(4, 120, 87, 0.14)',
                    borderWidth: 3,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#047857',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 5,
                    fill: true,
                    tension: 0.38,
                },
                {
                    label: 'Pembelian',
                    data: chartData.value.purchases,
                    borderColor: '#d97706',
                    backgroundColor: 'rgba(245, 158, 11, 0.12)',
                    borderWidth: 3,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#d97706',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 5,
                    fill: true,
                    tension: 0.38,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index',
            },
            plugins: {
                legend: {
                    align: 'end',
                    labels: {
                        boxHeight: 8,
                        boxWidth: 22,
                        color: '#475569',
                        font: {
                            family: 'Inter, ui-sans-serif, system-ui, sans-serif',
                            size: 12,
                            weight: 700,
                        },
                        useBorderRadius: true,
                    },
                },
                tooltip: {
                    backgroundColor: '#0f172a',
                    borderColor: 'rgba(148, 163, 184, 0.25)',
                    borderWidth: 1,
                    displayColors: true,
                    padding: 12,
                    callbacks: {
                        label: (context) => `${context.dataset.label}: ${formatCurrency(context.parsed.y)}`,
                    },
                },
            },
            scales: {
                x: {
                    border: {
                        display: false,
                    },
                    grid: {
                        display: false,
                    },
                    ticks: {
                        color: '#64748b',
                        font: {
                            size: 12,
                            weight: 600,
                        },
                    },
                },
                y: {
                    beginAtZero: true,
                    border: {
                        display: false,
                    },
                    grid: {
                        color: 'rgba(148, 163, 184, 0.18)',
                    },
                    ticks: {
                        color: '#64748b',
                        maxTicksLimit: 5,
                        callback: (value) => formatCompactCurrency(value),
                    },
                },
            },
        },
    });
};

onMounted(() => {
    window.requestAnimationFrame(() => {
        loadingSummary.value = false;
    });

    renderChart();
});

watch(() => props.dashboard.chart, () => {
    renderChart();
}, { deep: true });

onBeforeUnmount(() => {
    chartInstance.value?.destroy();
});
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
                class="rounded-md border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-500">{{ card.label }}</p>
                        <p class="mt-2 truncate text-2xl font-bold tabular-nums text-slate-900">{{ formatValue(card) }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ card.meta }}</p>
                    </div>
                    <div class="shrink-0 rounded-md bg-primary-50 p-2 text-primary-700">
                        <component :is="icons[card.key] ?? BarChart3" class="h-5 w-5" aria-hidden="true" />
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_420px]">
            <section v-if="dashboard.chart.length" class="min-w-0 rounded-md border border-slate-200 bg-white p-5 shadow-sm">
                <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Tren Penjualan & Pembelian</h2>
                        <p class="text-sm text-slate-500">Perbandingan nominal 6 bulan terakhir.</p>
                    </div>
                    <Badge variant="super-admin">6 Bulan</Badge>
                </div>
                <div class="h-72 min-w-0 sm:h-80">
                    <canvas ref="chartCanvas" aria-label="Grafik tren penjualan dan pembelian" role="img" />
                </div>
            </section>

            <section v-if="dashboard.recentTransactions.length" class="min-w-0">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-slate-900">Transaksi Terbaru</h2>
                    <Badge variant="completed">{{ dashboard.recentTransactions.length }} item</Badge>
                </div>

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
        </div>

        <section class="mt-6 min-w-0">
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
    </AuthenticatedLayout>
</template>
