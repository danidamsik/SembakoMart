<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ProductForm from '@/Pages/Products/Partials/ProductForm.vue';

const props = defineProps({
    product: { type: Object, default: null },
    categories: { type: Array, required: true },
    units: { type: Array, required: true },
    defaultLowStockThreshold: { type: Number, default: 0 },
});

const isEdit = computed(() => Boolean(props.product));
const title = computed(() => `${isEdit.value ? 'Edit' : 'Tambah'} Produk`);

const form = useForm({
    category_id: props.product?.category_id ?? '',
    unit_id: props.product?.unit_id ?? '',
    code: props.product?.code ?? '',
    name: props.product?.name ?? '',
    description: props.product?.description ?? '',
    purchase_price: props.product?.purchase_price ?? 0,
    selling_price: props.product?.selling_price ?? 0,
    stock: props.product?.stock ?? 0,
    low_stock_threshold: props.product?.low_stock_threshold ?? props.defaultLowStockThreshold,
    is_active: props.product ? (props.product.is_active ? 1 : 0) : 1,
});

const submit = () => {
    if (isEdit.value) {
        form
            .transform((data) => ({ ...data, _method: 'put' }))
            .post(route('products.update', props.product.id), {
                forceFormData: true,
                onFinish: () => form.transform((data) => data),
            });
    } else {
        form
            .transform(({ code, ...data }) => data)
            .post(route('products.store'), {
                forceFormData: true,
                onFinish: () => form.transform((data) => data),
            });
    }
};
</script>

<template>
    <Head :title="title" />

    <AuthenticatedLayout
        :title="title"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Produk & Stok', href: '/products' },
            { label: title },
        ]"
    >
        <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
            <ProductForm
                :form="form"
                :categories="categories"
                :units="units"
                :is-edit="isEdit"
                cancel-href="/products"
                @submit="submit"
            />
        </div>
    </AuthenticatedLayout>
</template>
