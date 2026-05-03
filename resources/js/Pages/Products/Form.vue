<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormField from '@/Components/FormField.vue';
import NumberInput from '@/Components/NumberInput.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    product: { type: Object, default: null },
    categories: { type: Array, required: true },
    units: { type: Array, required: true },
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
    low_stock_threshold: props.product?.low_stock_threshold ?? 0,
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
            <form class="space-y-5" @submit.prevent="submit">
                <div class="grid gap-5 md:grid-cols-2">
                    <FormField id="category_id" label="Kategori" :error="form.errors.category_id">
                        <SelectInput
                            id="category_id"
                            v-model="form.category_id"
                            :options="categories.map((category) => ({ value: category.id, label: category.name }))"
                            placeholder="Pilih kategori"
                        />
                    </FormField>

                    <FormField id="unit_id" label="Satuan" :error="form.errors.unit_id">
                        <SelectInput
                            id="unit_id"
                            v-model="form.unit_id"
                            :options="units.map((unit) => ({ value: unit.id, label: `${unit.name} (${unit.symbol})` }))"
                            placeholder="Pilih satuan"
                        />
                    </FormField>

                    <FormField v-if="isEdit" id="code" label="Kode Produk" :error="form.errors.code">
                        <TextInput id="code" v-model="form.code" class="block w-full" />
                    </FormField>

                    <FormField id="name" label="Nama Produk" :error="form.errors.name">
                        <TextInput id="name" v-model="form.name" class="block w-full" required />
                    </FormField>

                    <FormField id="purchase_price" label="Harga Beli" :error="form.errors.purchase_price">
                        <CurrencyInput id="purchase_price" v-model="form.purchase_price" />
                    </FormField>

                    <FormField id="selling_price" label="Harga Jual" :error="form.errors.selling_price">
                        <CurrencyInput id="selling_price" v-model="form.selling_price" />
                    </FormField>

                    <FormField id="stock" label="Stok" :error="form.errors.stock" hint="Perubahan stok akan otomatis tercatat di riwayat stok.">
                        <NumberInput id="stock" v-model="form.stock" />
                    </FormField>

                    <FormField id="low_stock_threshold" label="Batas Stok Minimum" :error="form.errors.low_stock_threshold">
                        <NumberInput id="low_stock_threshold" v-model="form.low_stock_threshold" />
                    </FormField>

                    <FormField id="is_active" label="Status" :error="form.errors.is_active">
                        <SelectInput
                            id="is_active"
                            v-model="form.is_active"
                            :options="[
                                { value: 1, label: 'Active' },
                                { value: 0, label: 'Inactive' },
                            ]"
                        />
                    </FormField>

                    <FormField id="description" label="Deskripsi" :error="form.errors.description" class="md:col-span-2">
                        <TextareaInput id="description" v-model="form.description" />
                    </FormField>
                </div>

                <div class="flex justify-end gap-2">
                    <AppButton href="/products" variant="secondary">Batal</AppButton>
                    <AppButton type="submit" :loading="form.processing">Simpan Produk</AppButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
