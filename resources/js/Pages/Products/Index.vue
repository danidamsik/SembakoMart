<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, Plus, Search, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import IconButton from '@/Components/IconButton.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
    products: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    categories: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const rows = computed(() => props.products.data ?? []);
const selectedProduct = ref(null);
const deleteForm = useForm({});
const filterForm = ref({
    search: props.filters.search ?? '',
    category_id: props.filters.category_id ?? '',
    stock_status: props.filters.stock_status ?? '',
});

let debounceTimer = null;
watch(filterForm, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get('/products', filterForm.value, { preserveState: true, replace: true });
    }, 300);
}, { deep: true });

const columns = [
    { key: 'code', label: 'Kode' },
    { key: 'name', label: 'Produk' },
    { key: 'category', label: 'Kategori' },
    { key: 'selling_price', label: 'Harga Jual', align: 'right' },
    { key: 'stock', label: 'Stok', align: 'right' },
    { key: 'stock_status', label: 'Status Stok' },
    { key: 'is_active', label: 'Status' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value ?? 0));

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value ?? 0));

const destroyProduct = () => {
    deleteForm.delete(route('products.destroy', selectedProduct.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedProduct.value = null;
        },
    });
};
</script>

<template>
    <Head title="Produk" />

    <AuthenticatedLayout
        title="Produk"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Produk' },
        ]"
    >
        <template #description>
            Kelola produk, harga, stok awal, status aktif, dan batas stok minimum.
        </template>
        <template v-if="canManage" #actions>
            <AppButton href="/products/create">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Tambah Produk
            </AppButton>
        </template>

        <div class="mb-4 grid gap-3 rounded-md border border-slate-200 bg-white p-4 sm:grid-cols-2 md:grid-cols-[1fr_220px_180px]">
            <div class="relative">
                <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" aria-hidden="true" />
                <TextInput v-model="filterForm.search" class="block w-full pl-9" placeholder="Cari kode atau nama produk" />
            </div>
            <SelectInput
                v-model="filterForm.category_id"
                :options="categories.map((category) => ({ value: category.id, label: category.name }))"
                placeholder="Semua kategori"
            />
            <SelectInput
                v-model="filterForm.stock_status"
                :options="[
                    { value: 'low', label: 'Stok Menipis' },
                    { value: 'out', label: 'Stok Habis' },
                ]"
                placeholder="Semua stok"
            />
        </div>

        <DataTable v-if="rows.length" :columns="columns" :rows="rows">
            <template #cell-selling_price="{ value }">{{ formatCurrency(value) }}</template>
            <template #cell-stock="{ row }">{{ formatNumber(row.stock) }} {{ row.unit }}</template>
            <template #cell-stock_status="{ value }">
                <Badge :variant="value === 'Aman' ? 'safe' : (value === 'Habis' ? 'out' : 'low-stock')">{{ value }}</Badge>
            </template>
            <template #cell-is_active="{ value }">
                <Badge :variant="value ? 'active' : 'inactive'">{{ value ? 'Active' : 'Inactive' }}</Badge>
            </template>
            <template #cell-actions="{ row }">
                <div v-if="canManage" class="flex justify-end gap-2">
                    <IconButton :href="route('products.edit', row.id)" label="Edit produk">
                        <Edit class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                    <IconButton label="Hapus produk" variant="danger" @click="selectedProduct = row; deleteForm.clearErrors()">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                </div>
                <span v-else class="text-sm text-slate-400">Lihat</span>
            </template>
        </DataTable>

        <EmptyState
            v-else
            title="Belum ada produk"
            description="Produk akan tampil setelah dibuat atau filter diubah."
            :action-label="canManage ? 'Tambah Produk' : ''"
            :action-href="canManage ? '/products/create' : ''"
        />

        <div class="mt-4">
            <Pagination :links="products.links" />
        </div>

        <DeleteConfirmationModal
            :show="Boolean(selectedProduct)"
            :item-name="selectedProduct?.name"
            :processing="deleteForm.processing"
            :blocked-message="deleteForm.errors.product || (selectedProduct && !selectedProduct.can_delete ? 'Produk yang sudah terkait transaksi atau stock movement tidak dapat dihapus.' : '')"
            @close="selectedProduct = null"
            @confirm="destroyProduct"
        />
    </AuthenticatedLayout>
</template>
