<script setup>
import AppButton from '@/Components/AppButton.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import FormField from '@/Components/FormField.vue';
import NumberInput from '@/Components/NumberInput.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    categories: {
        type: Array,
        required: true,
    },
    units: {
        type: Array,
        required: true,
    },
    isEdit: {
        type: Boolean,
        default: false,
    },
    submitLabel: {
        type: String,
        default: 'Simpan Produk',
    },
    cancelHref: {
        type: String,
        default: '',
    },
});

defineEmits(['submit', 'cancel']);
</script>

<template>
    <form class="space-y-5" @submit.prevent="$emit('submit')">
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
            <AppButton type="button" variant="secondary" :href="cancelHref || null" @click="$emit('cancel')">Batal</AppButton>
            <AppButton type="submit" :loading="form.processing">{{ submitLabel }}</AppButton>
        </div>
    </form>
</template>
