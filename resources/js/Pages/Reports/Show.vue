<script setup>
import { computed, ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { Download, Search } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import DataTable from '@/Components/DataTable.vue';
import DateInput from '@/Components/DateInput.vue';
import EmptyState from '@/Components/EmptyState.vue';
import ErrorState from '@/Components/ErrorState.vue';
import FormField from '@/Components/FormField.vue';
import SelectInput from '@/Components/SelectInput.vue';

const props = defineProps({
    reports: { type: Array, default: () => [] },
    report: { type: Object, required: true },
    columns: { type: Array, default: () => [] },
    rows: { type: Array, default: () => [] },
    summary: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
    suppliers: { type: Array, default: () => [] },
});

const filterForm = ref({
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
    supplier_id: props.filters.supplier_id ?? '',
});
const exportLoading = ref('');

const currentRows = computed(() => props.rows ?? []);
const summaryItems = computed(() => Object.entries(props.summary ?? {}).map(([key, value]) => ({
    key,
    label: key.replaceAll('_', ' '),
    value,
})));

const formatValue = (key, value) => {
    if (['total', 'amount', 'total_sales', 'total_purchases', 'total_expenses', 'revenue', 'cost', 'gross_profit'].includes(key)) {
        return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value ?? 0));
    }

    if (typeof value === 'number') {
        return new Intl.NumberFormat('id-ID').format(value);
    }

    return value ?? '-';
};

const notify = (type, message, title = '') => {
    window.dispatchEvent(new CustomEvent('sembako:toast', {
        detail: { type, title, message },
    }));
};

const exportErrorMessage = async (error) => {
    const data = error.response?.data;

    if (data instanceof Blob) {
        const text = await data.text();

        if (!text) {
            return 'Export gagal diproses.';
        }

        try {
            return JSON.parse(text).message ?? text;
        } catch {
            return text;
        }
    }

    return data?.message ?? error.message ?? 'Export gagal diproses.';
};

const applyFilters = () => {
    router.get(route('reports.show', props.report.key), filterForm.value, { preserveState: true, replace: true });
};

const resetFilters = () => {
    filterForm.value = { date_from: '', date_to: '', supplier_id: '' };
    router.get(route('reports.show', props.report.key), {}, { preserveState: true, replace: true });
};

const exportReport = async (format) => {
    exportLoading.value = format;

    try {
        const response = await window.axios.get(route('reports.export', props.report.key), {
            params: { ...filterForm.value, format },
            responseType: 'blob',
        });
        const blob = new Blob([response.data], { type: response.headers['content-type'] });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        const disposition = response.headers['content-disposition'] ?? '';
        const match = disposition.match(/filename="?([^"]+)"?/);
        link.href = url;
        link.download = match?.[1] ?? `sembakomart-${props.report.key}.${format}`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
        notify('success', `Laporan ${format.toUpperCase()} berhasil diunduh.`, 'Export berhasil');
    } catch (error) {
        notify('error', await exportErrorMessage(error), 'Export gagal');
    } finally {
        exportLoading.value = '';
    }
};
</script>

<template>
    <Head :title="report.title" />

    <AuthenticatedLayout
        :title="report.title"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Laporan', href: '/reports' },
            { label: report.title },
        ]"
    >
        <template #description>
            Data laporan mengikuti filter aktif. Export berjalan tanpa reload halaman.
        </template>

        <template #actions>
            <AppButton href="/reports" variant="secondary">Semua Laporan</AppButton>
        </template>

        <div class="mb-4 flex flex-wrap gap-2">
            <AppButton
                v-for="item in reports"
                :key="item.key"
                :href="route('reports.show', item.key)"
                :variant="item.key === report.key ? 'primary' : 'secondary'"
                size="sm"
            >
                {{ item.title }}
            </AppButton>
        </div>

        <form class="mb-4 rounded-md border border-slate-200 bg-white p-4" @submit.prevent="applyFilters">
            <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-[180px_180px_220px_auto] md:items-end">
                <FormField id="date_from" label="Dari">
                    <DateInput id="date_from" v-model="filterForm.date_from" />
                </FormField>
                <FormField id="date_to" label="Sampai">
                    <DateInput id="date_to" v-model="filterForm.date_to" />
                </FormField>
                <FormField v-if="report.key === 'purchases'" id="supplier_id" label="Supplier">
                    <SelectInput
                        id="supplier_id"
                        v-model="filterForm.supplier_id"
                        :options="suppliers.map((supplier) => ({ value: supplier.id, label: supplier.name }))"
                        placeholder="Semua supplier"
                    />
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

        <ErrorState
            v-if="report.dateMissing"
            class="mb-4"
            title="Filter tanggal wajib diisi"
            message="Isi tanggal awal dan tanggal akhir sebelum menampilkan atau export laporan ini."
        />

        <div v-if="summaryItems.length" class="mb-4 grid gap-3 md:grid-cols-3">
            <div v-for="item in summaryItems" :key="item.key" class="rounded-md border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">{{ item.label }}</p>
                <p class="mt-1 text-xl font-bold text-slate-900">{{ formatValue(item.key, item.value) }}</p>
            </div>
        </div>

        <div class="mb-4 flex justify-end gap-2">
            <AppButton
                type="button"
                variant="secondary"
                :loading="exportLoading === 'pdf'"
                :disabled="Boolean(exportLoading)"
                @click="exportReport('pdf')"
            >
                <Download class="h-4 w-4" aria-hidden="true" />
                PDF
            </AppButton>
            <AppButton
                type="button"
                :loading="exportLoading === 'xlsx'"
                :disabled="Boolean(exportLoading)"
                @click="exportReport('xlsx')"
            >
                <Download class="h-4 w-4" aria-hidden="true" />
                Excel
            </AppButton>
        </div>

        <DataTable v-if="currentRows.length" :columns="columns" :rows="currentRows">
            <template v-for="column in columns" #[`cell-${column.key}`]="{ value }" :key="column.key">
                {{ formatValue(column.key, value) }}
            </template>
        </DataTable>

        <EmptyState
            v-else
            title="Data laporan belum tersedia"
            :description="report.dateMissing ? 'Isi filter tanggal untuk menampilkan data.' : 'Tidak ada data yang cocok dengan filter aktif.'"
        />
    </AuthenticatedLayout>
</template>
