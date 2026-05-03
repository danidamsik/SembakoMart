<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Search, ShoppingCart, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import IconButton from '@/Components/IconButton.vue';
import NumberInput from '@/Components/NumberInput.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    customers: { type: Array, default: () => [] },
});

const search = ref('');
const products = ref([]);
const loadingProducts = ref(false);

const form = useForm({
    customer_id: '',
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

        <div class="grid gap-5 xl:grid-cols-[1fr_minmax(0,420px)]">
            <div class="min-w-0 space-y-4">
                <div class="rounded-md border border-slate-200 bg-white p-4">
                    <div class="relative">
                        <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" aria-hidden="true" />
                        <TextInput v-model="search" class="block w-full pl-9" placeholder="Cari kode atau nama produk" />
                    </div>
                </div>

                <div class="grid gap-3 md:grid-cols-2 2xl:grid-cols-3">
                    <button
                        v-for="product in products"
                        :key="product.id"
                        type="button"
                        class="rounded-md border border-slate-200 bg-white p-4 text-left shadow-sm transition hover:border-primary-300 hover:bg-primary-50 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="!product.can_sell"
                        @click="addProduct(product)"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-semibold text-slate-500">{{ product.code }}</p>
                                <p class="mt-1 font-bold text-slate-900">{{ product.name }}</p>
                            </div>
                            <Badge :variant="product.stock > 0 ? 'safe' : 'out'">{{ product.stock > 0 ? 'Tersedia' : 'Habis' }}</Badge>
                        </div>
                        <div class="mt-4 flex items-end justify-between gap-3 text-sm">
                            <span class="font-bold text-primary-800">{{ formatCurrency(product.selling_price) }}</span>
                            <span class="text-slate-500">Stok {{ formatNumber(product.stock) }} {{ product.unit }}</span>
                        </div>
                    </button>
                </div>

                <EmptyState
                    v-if="!loadingProducts && !products.length"
                    title="Produk tidak ditemukan"
                    description="Coba kata kunci lain atau cek status aktif produk."
                />
            </div>

            <form class="space-y-4" @submit.prevent="submit">
                <div class="rounded-md border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                            <ShoppingCart class="h-5 w-5" aria-hidden="true" />
                            Keranjang
                        </h2>
                        <Badge>{{ form.items.length }} item</Badge>
                    </div>

                    <div v-if="form.items.length" class="space-y-3">
                        <div
                            v-for="(item, index) in form.items"
                            :key="item.product_id"
                            class="rounded-md border border-slate-200 p-3"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold text-slate-500">{{ item.code }}</p>
                                    <p class="font-bold text-slate-900">{{ item.name }}</p>
                                    <p class="text-xs text-slate-500">Stok {{ formatNumber(item.stock) }} {{ item.unit }}</p>
                                </div>
                                <IconButton label="Hapus item" variant="danger" @click="removeItem(index)">
                                    <Trash2 class="h-4 w-4" aria-hidden="true" />
                                </IconButton>
                            </div>

                            <div class="mt-3 grid grid-cols-2 gap-3">
                                <FormField :id="`items_${index}_quantity`" label="Qty" :error="form.errors[`items.${index}.quantity`]">
                                    <NumberInput :id="`items_${index}_quantity`" v-model="item.quantity" min="0.01" :max="item.stock" />
                                </FormField>
                                <FormField :id="`items_${index}_discount`" label="Diskon" :error="form.errors[`items.${index}.discount`]">
                                    <CurrencyInput :id="`items_${index}_discount`" v-model="item.discount" />
                                </FormField>
                            </div>

                            <div class="mt-3 flex justify-between text-sm">
                                <span class="text-slate-500">{{ formatCurrency(item.selling_price) }} / {{ item.unit }}</span>
                                <span class="font-bold text-slate-900">
                                    {{ formatCurrency((Number(item.quantity || 0) * Number(item.selling_price || 0)) - Number(item.discount || 0)) }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <EmptyState
                        v-else
                        title="Keranjang kosong"
                        description="Cari produk lalu tambahkan ke keranjang."
                    />

                    <p v-if="form.errors.items" class="mt-2 text-sm text-red-600">{{ form.errors.items }}</p>
                </div>

                <div class="rounded-md border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="grid gap-4">
                        <FormField id="customer_id" label="Customer" :error="form.errors.customer_id">
                            <SelectInput
                                id="customer_id"
                                v-model="form.customer_id"
                                :options="customers.map((customer) => ({ value: customer.id, label: customer.phone ? `${customer.name} - ${customer.phone}` : customer.name }))"
                                placeholder="Umum"
                            />
                        </FormField>

                        <div class="grid grid-cols-2 gap-3">
                            <FormField id="discount" label="Diskon Transaksi" :error="form.errors.discount">
                                <CurrencyInput id="discount" v-model="form.discount" />
                            </FormField>
                            <FormField id="payment_method" label="Pembayaran" :error="form.errors.payment_method">
                                <SelectInput
                                    id="payment_method"
                                    v-model="form.payment_method"
                                    :options="[
                                        { value: 'cash', label: 'Cash' },
                                        { value: 'transfer', label: 'Transfer' },
                                        { value: 'qris', label: 'QRIS' },
                                        { value: 'other', label: 'Other' },
                                    ]"
                                />
                            </FormField>
                        </div>

                        <FormField id="paid_amount" label="Jumlah Bayar" :error="form.errors.paid_amount">
                            <CurrencyInput id="paid_amount" v-model="form.paid_amount" :disabled="form.payment_method !== 'cash'" />
                        </FormField>

                        <FormField id="notes" label="Catatan" :error="form.errors.notes">
                            <TextareaInput id="notes" v-model="form.notes" />
                        </FormField>
                    </div>

                    <div class="mt-5 rounded-md bg-slate-50 p-4 text-sm">
                        <div class="flex justify-between">
                            <span class="text-slate-500">Subtotal</span>
                            <span class="font-semibold text-slate-900">{{ formatCurrency(subtotal) }}</span>
                        </div>
                        <div class="mt-2 flex justify-between">
                            <span class="text-slate-500">Diskon</span>
                            <span class="font-semibold text-slate-900">{{ formatCurrency(form.discount) }}</span>
                        </div>
                        <div class="mt-3 flex justify-between border-t border-slate-200 pt-3 text-base">
                            <span class="font-bold text-slate-700">Total</span>
                            <span class="font-bold text-slate-900">{{ formatCurrency(total) }}</span>
                        </div>
                        <div class="mt-2 flex justify-between">
                            <span class="text-slate-500">Kembalian</span>
                            <span class="font-semibold text-slate-900">{{ formatCurrency(changeAmount) }}</span>
                        </div>
                    </div>

                    <AppButton class="mt-4 w-full" type="submit" size="lg" :loading="form.processing" :disabled="!form.items.length">
                        Simpan Penjualan
                    </AppButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
