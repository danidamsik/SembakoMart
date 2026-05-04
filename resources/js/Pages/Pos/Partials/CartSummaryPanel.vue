<script setup>
import { ShoppingCart, Trash2 } from 'lucide-vue-next';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import IconButton from '@/Components/IconButton.vue';
import NumberInput from '@/Components/NumberInput.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    subtotal: {
        type: Number,
        required: true,
    },
    total: {
        type: Number,
        required: true,
    },
    changeAmount: {
        type: Number,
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

defineEmits(['remove-item']);
</script>

<template>
    <aside class="min-w-0 space-y-4">
        <div class="rounded-md border border-slate-200 bg-white p-4 shadow-sm">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="flex items-center gap-2 text-base font-bold text-slate-900">
                    <ShoppingCart class="h-5 w-5" aria-hidden="true" />
                    Keranjang
                </h2>
                <Badge>{{ form.items.length }} item</Badge>
            </div>

            <div v-if="form.items.length" class="max-h-[30rem] space-y-3 overflow-y-auto pr-2 [scrollbar-gutter:stable]">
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
                        <IconButton label="Hapus item" variant="danger" @click="$emit('remove-item', index)">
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
            <div class="rounded-md bg-slate-50 p-4 text-sm">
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
    </aside>
</template>
