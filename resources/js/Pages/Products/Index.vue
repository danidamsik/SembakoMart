<script setup>
import { computed, ref, watch } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ClipboardList, Edit, Plus, Search } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import EmptyState from '@/Components/EmptyState.vue';
import IconButton from '@/Components/IconButton.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import { useAppSettings } from '@/Composables/useAppSettings';
import { formatCurrency } from '@/Utils/formatters';
import ProductForm from '@/Pages/Products/Partials/ProductForm.vue';

const props = defineProps({
    products: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    categories: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
});

const rows = computed(() => props.products.data ?? []);
const filterForm = ref({
    search: props.filters.search ?? '',
    category_id: props.filters.category_id ?? '',
    stock_status: props.filters.stock_status ?? '',
});
const productModalMode = ref(null);
const selectedProduct = ref(null);
const { settings } = useAppSettings();

const productFormData = (product = null) => ({
    category_id: product?.category_id ?? '',
    unit_id: product?.unit_id ?? '',
    code: product?.code ?? '',
    name: product?.name ?? '',
    description: product?.description ?? '',
    purchase_price: product?.purchase_price ?? 0,
    selling_price: product?.selling_price ?? 0,
    stock: product?.stock ?? 0,
    low_stock_threshold: product?.low_stock_threshold ?? settings.value.defaultLowStockThreshold ?? 0,
    is_active: product ? (product.is_active ? 1 : 0) : 1,
});

const productForm = useForm(productFormData());
const isProductEdit = computed(() => productModalMode.value === 'edit');
const productFormTitle = computed(() => `${isProductEdit.value ? 'Edit' : 'Tambah'} Produk`);

let debounceTimer = null;
watch(filterForm, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        router.get('/products', filterForm.value, { preserveState: true, replace: true });
    }, 300);
}, { deep: true });

const baseColumns = [
    { key: 'code', label: 'Kode' },
    { key: 'name', label: 'Produk' },
    { key: 'category', label: 'Kategori' },
    { key: 'selling_price', label: 'Harga Jual', align: 'right' },
    { key: 'stock', label: 'Stok', align: 'right' },
    { key: 'low_stock_threshold', label: 'Batas Min.', align: 'right' },
    { key: 'stock_status', label: 'Status Stok' },
    { key: 'is_active', label: 'Status' },
];

const columns = computed(() => [
    ...baseColumns,
    ...(props.canManage ? [{ key: 'actions', label: 'Aksi', align: 'right' }] : []),
]);

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value ?? 0));

const fillProductForm = (product = null) => {
    Object.entries(productFormData(product)).forEach(([key, value]) => {
        productForm[key] = value;
    });
    productForm.clearErrors();
};

const openCreateProduct = () => {
    selectedProduct.value = null;
    fillProductForm();
    productModalMode.value = 'create';
};

const openEditProduct = (product) => {
    selectedProduct.value = product;
    fillProductForm(product);
    productModalMode.value = 'edit';
};

const closeProductModal = () => {
    productModalMode.value = null;
    selectedProduct.value = null;
    productForm.clearErrors();
};

const submitProductForm = () => {
    const options = {
        preserveScroll: true,
        onSuccess: closeProductModal,
    };

    if (isProductEdit.value) {
        productForm.put(route('products.update', selectedProduct.value.id), options);
    } else {
        productForm.post(route('products.store'), options);
    }
};
</script>

<template>
    <Head title="Produk & Stok" />

    <AuthenticatedLayout
        title="Produk & Stok"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Produk & Stok' },
        ]"
    >
        <template #description>
            Kelola produk, harga, stok, status aktif, dan batas stok minimum.
        </template>
        <template #actions>
            <AppButton href="/stock/movements" variant="secondary">
                <ClipboardList class="h-4 w-4" aria-hidden="true" />
                Riwayat Stok
            </AppButton>
            <AppButton v-if="canManage" @click="openCreateProduct">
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
                    { value: 'safe', label: 'Aman' },
                    { value: 'attention', label: 'Perlu Perhatian' },
                    { value: 'low', label: 'Menipis' },
                    { value: 'out', label: 'Habis' },
                ]"
                placeholder="Semua stok"
            />
        </div>

        <DataTable v-if="rows.length" :columns="columns" :rows="rows">
            <template #cell-selling_price="{ value }">{{ formatCurrency(value) }}</template>
            <template #cell-stock="{ row }">{{ formatNumber(row.stock) }} {{ row.unit }}</template>
            <template #cell-low_stock_threshold="{ row }">{{ formatNumber(row.low_stock_threshold) }} {{ row.unit }}</template>
            <template #cell-stock_status="{ value }">
                <Badge :variant="value === 'Aman' ? 'safe' : (value === 'Habis' ? 'out' : 'low-stock')">{{ value }}</Badge>
            </template>
            <template #cell-is_active="{ value }">
                <Badge :variant="value ? 'active' : 'inactive'">{{ value ? 'Active' : 'Inactive' }}</Badge>
            </template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end">
                    <IconButton label="Edit produk dan stok" @click="openEditProduct(row)">
                        <Edit class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                </div>
            </template>
        </DataTable>

        <EmptyState
            v-else
            title="Belum ada produk"
            description="Produk akan tampil setelah dibuat atau filter diubah."
            :action-label="canManage ? 'Tambah Produk' : ''"
            @action="openCreateProduct"
        />

        <div class="mt-4">
            <Pagination :links="products.links" />
        </div>

        <Modal :show="Boolean(productModalMode)" max-width="2xl" @close="closeProductModal">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-lg font-bold text-slate-900">{{ productFormTitle }}</h2>
            </div>
            <div class="px-6 py-5">
                <ProductForm
                    :form="productForm"
                    :categories="categories"
                    :units="units"
                    :is-edit="isProductEdit"
                    :submit-label="isProductEdit ? 'Simpan Perubahan' : 'Simpan Produk'"
                    @cancel="closeProductModal"
                    @submit="submitProductForm"
                />
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
