<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import FormField from '@/Components/FormField.vue';
import NumberInput from '@/Components/NumberInput.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    products: { type: Array, default: () => [] },
});

const form = useForm({
    product_id: '',
    mode: 'increase',
    quantity: 0,
    reason: '',
});

const selectedProduct = computed(() => props.products.find((product) => Number(product.id) === Number(form.product_id)));
const currentStock = computed(() => {
    if (!selectedProduct.value) {
        return '-';
    }

    return `${new Intl.NumberFormat('id-ID').format(Number(selectedProduct.value.stock ?? 0))} ${selectedProduct.value.unit ?? ''}`;
});

const submit = () => {
    form.post(route('stock.adjustments.store'));
};
</script>

<template>
    <Head title="Adjust Stok" />

    <AuthenticatedLayout
        title="Adjust Stok"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Produk & Stok', href: '/products' },
            { label: 'Adjust Stok' },
        ]"
    >
        <template #description>
            Koreksi stok manual wajib disertai alasan dan akan tercatat sebagai stock movement.
        </template>

        <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
            <form class="space-y-5" @submit.prevent="submit">
                <div class="grid gap-5 md:grid-cols-2">
                    <FormField id="product_id" label="Produk" :error="form.errors.product_id">
                        <SelectInput
                            id="product_id"
                            v-model="form.product_id"
                            :options="products.map((product) => ({ value: product.id, label: product.label }))"
                            placeholder="Pilih produk"
                            required
                        />
                    </FormField>

                    <div class="rounded-md border border-slate-200 bg-slate-50 px-4 py-3">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Stok Saat Ini</p>
                        <p class="mt-1 text-xl font-bold text-slate-900">{{ currentStock }}</p>
                    </div>

                    <FormField id="mode" label="Jenis Penyesuaian" :error="form.errors.mode">
                        <SelectInput
                            id="mode"
                            v-model="form.mode"
                            :options="[
                                { value: 'increase', label: 'Tambah stok' },
                                { value: 'decrease', label: 'Kurangi stok' },
                                { value: 'set', label: 'Set stok akhir' },
                            ]"
                        />
                    </FormField>

                    <FormField id="quantity" :label="form.mode === 'set' ? 'Stok Akhir' : 'Jumlah'" :error="form.errors.quantity">
                        <NumberInput id="quantity" v-model="form.quantity" min="0" step="0.01" required />
                    </FormField>

                    <FormField id="reason" label="Alasan" :error="form.errors.reason" class="md:col-span-2" hint="Contoh: koreksi hasil stock opname, barang rusak, atau selisih timbang.">
                        <TextareaInput id="reason" v-model="form.reason" required />
                    </FormField>
                </div>

                <div class="flex justify-end gap-2">
                    <AppButton href="/products" variant="secondary">Batal</AppButton>
                    <AppButton type="submit" :loading="form.processing">Simpan Adjustment</AppButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
