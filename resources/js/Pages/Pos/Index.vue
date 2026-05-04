<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import CartSummaryPanel from '@/Pages/Pos/Partials/CartSummaryPanel.vue';
import ProductPaymentPanel from '@/Pages/Pos/Partials/ProductPaymentPanel.vue';

const search = ref('');
const products = ref([]);
const loadingProducts = ref(false);

const form = useForm({
    discount: 0,
    paid_amount: 0,
    payment_method: 'cash',
    notes: '',
    items: [],
});

const subtotal = computed(() => form.items.reduce((total, item) => total + ((Number(item.quantity || 0) * Number(item.selling_price || 0)) - Number(item.discount || 0)), 0));
const total = computed(() => Math.max(subtotal.value - Number(form.discount || 0), 0));
const changeAmount = computed(() => form.payment_method === 'cash' ? Math.max(Number(form.paid_amount || 0) - total.value, 0) : 0);

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value ?? 0));

const formatNumber = (value) => new Intl.NumberFormat('id-ID').format(Number(value ?? 0));

let debounceTimer = null;
const searchProducts = async () => {
    loadingProducts.value = true;

    try {
        const response = await window.axios.get(route('pos.products'), {
            params: { search: search.value },
        });
        products.value = response.data.products ?? [];
    } finally {
        loadingProducts.value = false;
    }
};

watch(search, () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(searchProducts, 300);
}, { immediate: true });

watch(() => form.payment_method, (method) => {
    if (method !== 'cash') {
        form.paid_amount = total.value;
    }
});

watch(total, (value) => {
    if (form.payment_method !== 'cash') {
        form.paid_amount = value;
    }
});

const cartItemFor = (productId) => form.items.find((item) => Number(item.product_id) === Number(productId));

const addProduct = (product) => {
    if (!product.can_sell) {
        return;
    }

    const existing = cartItemFor(product.id);

    if (existing) {
        existing.quantity = Math.min(Number(existing.quantity) + 1, Number(existing.stock));
        return;
    }

    form.items.push({
        product_id: product.id,
        code: product.code,
        name: product.name,
        unit: product.unit,
        stock: product.stock,
        quantity: 1,
        selling_price: product.selling_price,
        discount: 0,
    });
};

const removeItem = (index) => {
    form.items.splice(index, 1);
};

const submit = () => {
    form.post(route('sales.store'));
};
</script>

<template>
    <Head title="Kasir / POS" />

    <AuthenticatedLayout
        title="Kasir / POS"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Kasir / POS' },
        ]"
    >
        <template #description>
            Buat transaksi penjualan completed. Stok dikurangi dan stock movement dicatat saat transaksi disimpan.
        </template>

        <form class="space-y-5" @submit.prevent="submit">
            <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(360px,460px)]">
                <ProductPaymentPanel
                    v-model:search="search"
                    :products="products"
                    :loading-products="loadingProducts"
                    :form="form"
                    :format-currency="formatCurrency"
                    :format-number="formatNumber"
                    @add-product="addProduct"
                />

                <CartSummaryPanel
                    :form="form"
                    :subtotal="subtotal"
                    :total="total"
                    :change-amount="changeAmount"
                    :format-currency="formatCurrency"
                    :format-number="formatNumber"
                    @remove-item="removeItem"
                />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
