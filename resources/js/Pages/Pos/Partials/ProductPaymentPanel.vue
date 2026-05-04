<script setup>
import { Search } from 'lucide-vue-next';
import Badge from '@/Components/Badge.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

defineProps({
    search: {
        type: String,
        default: '',
    },
    products: {
        type: Array,
        default: () => [],
    },
    loadingProducts: {
        type: Boolean,
        default: false,
    },
    form: {
        type: Object,
        required: true,
    },
    formatCurrency: {
        type: Function,
        required: true,
    },
    formatNumber: {
        type: Function,
        required: true,
    },
});

defineEmits(['update:search', 'add-product']);
</script>

<template>
    <section class="min-w-0 space-y-4">
        <div class="rounded-md border border-slate-200 bg-white p-4 shadow-sm">
            <div class="relative">
                <Search class="pointer-events-none absolute left-3 top-2.5 h-4 w-4 text-slate-400" aria-hidden="true" />
                <TextInput
                    :model-value="search"
                    class="block w-full pl-9"
                    placeholder="Cari kode atau nama produk"
                    @keydown.enter.prevent
                    @update:model-value="$emit('update:search', $event)"
                />
            </div>

            <div class="mt-4 max-h-[32rem] overflow-y-auto pr-2 [scrollbar-gutter:stable]">
                <div class="grid gap-3 md:grid-cols-2 2xl:grid-cols-3">
                    <button
                        v-for="product in products"
                        :key="product.id"
                        type="button"
                        class="rounded-md border border-slate-200 bg-white p-4 text-left shadow-sm transition hover:border-primary-300 hover:bg-primary-50 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="!product.can_sell"
                        @click="$emit('add-product', product)"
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
            </div>

            <EmptyState
                v-if="!loadingProducts && !products.length"
                class="mt-4"
                title="Produk tidak ditemukan"
                description="Coba kata kunci lain atau cek status aktif produk."
            />
        </div>

        <div class="rounded-md border border-slate-200 bg-white p-4 shadow-sm">
            <div class="grid gap-4 lg:grid-cols-2">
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

                <FormField id="discount" label="Diskon Transaksi" :error="form.errors.discount">
                    <CurrencyInput id="discount" v-model="form.discount" />
                </FormField>

                <FormField id="paid_amount" label="Jumlah Bayar" :error="form.errors.paid_amount">
                    <CurrencyInput id="paid_amount" v-model="form.paid_amount" :disabled="form.payment_method !== 'cash'" />
                </FormField>

                <FormField id="notes" label="Catatan" :error="form.errors.notes">
                    <TextareaInput id="notes" v-model="form.notes" />
                </FormField>
            </div>
        </div>
    </section>
</template>
