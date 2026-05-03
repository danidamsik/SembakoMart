<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import DateInput from '@/Components/DateInput.vue';
import FormField from '@/Components/FormField.vue';
import IconButton from '@/Components/IconButton.vue';
import NumberInput from '@/Components/NumberInput.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    suppliers: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    canComplete: { type: Boolean, default: false },
});

const today = new Date().toISOString().slice(0, 10);
const form = useForm({
    supplier_id: '',
    purchase_date: today,
    status: props.canComplete ? 'completed' : 'draft',
    discount: 0,
    notes: '',
    items: [
        { product_id: '', quantity: 1, purchase_price: 0 },
    ],
});

const statusOptions = computed(() => props.canComplete
    ? [
        { value: 'draft', label: 'Draft' },
        { value: 'completed', label: 'Completed' },
    ]
    : [{ value: 'draft', label: 'Draft' }]);

const subtotal = computed(() => form.items.reduce((total, item) => total + (Number(item.quantity || 0) * Number(item.purchase_price || 0)), 0));
const total = computed(() => Math.max(subtotal.value - Number(form.discount || 0), 0));

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value ?? 0));

const productFor = (id) => props.products.find((product) => Number(product.id) === Number(id));

const syncProduct = (item) => {
    const product = productFor(item.product_id);

    if (product) {
        item.purchase_price = product.purchase_price;
    }
};

const addItem = () => {
    form.items.push({ product_id: '', quantity: 1, purchase_price: 0 });
};

const removeItem = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const submit = () => {
    form.post(route('purchases.store'));
};
</script>

<template>
    <Head title="Buat Pembelian" />

    <AuthenticatedLayout
        title="Buat Pembelian"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Pembelian', href: '/purchases' },
            { label: 'Buat Pembelian' },
        ]"
    >
        <template #description>
            Draft tidak menambah stok. Status completed langsung menambah stok dan membuat stock movement.
        </template>

        <form class="space-y-5" @submit.prevent="submit">
            <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
                <div class="grid gap-5 md:grid-cols-2">
                    <FormField id="supplier_id" label="Supplier" :error="form.errors.supplier_id">
                        <SelectInput
                            id="supplier_id"
                            v-model="form.supplier_id"
                            :options="suppliers.map((supplier) => ({ value: supplier.id, label: supplier.name }))"
                            placeholder="Pilih supplier"
                        />
                    </FormField>

                    <FormField id="purchase_date" label="Tanggal Pembelian" :error="form.errors.purchase_date">
                        <DateInput id="purchase_date" v-model="form.purchase_date" required />
                    </FormField>

                    <FormField id="status" label="Status" :error="form.errors.status">
                        <SelectInput id="status" v-model="form.status" :options="statusOptions" />
                    </FormField>

                    <FormField id="discount" label="Diskon" :error="form.errors.discount">
                        <CurrencyInput id="discount" v-model="form.discount" />
                    </FormField>

                    <FormField id="notes" label="Catatan" :error="form.errors.notes" class="md:col-span-2">
                        <TextareaInput id="notes" v-model="form.notes" />
                    </FormField>
                </div>
            </div>

            <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-base font-bold text-slate-900">Item Pembelian</h2>
                    <AppButton type="button" variant="secondary" size="sm" @click="addItem">
                        <Plus class="h-4 w-4" aria-hidden="true" />
                        Tambah Item
                    </AppButton>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="(item, index) in form.items"
                        :key="index"
                        class="grid gap-3 rounded-md border border-slate-200 p-3 sm:grid-cols-2 lg:grid-cols-[1fr_140px_180px_44px] lg:items-start"
                    >
                        <FormField :id="`items_${index}_product_id`" label="Produk" :error="form.errors[`items.${index}.product_id`]">
                            <SelectInput
                                :id="`items_${index}_product_id`"
                                v-model="item.product_id"
                                :options="products.map((product) => ({ value: product.id, label: product.label }))"
                                placeholder="Pilih produk"
                                @update:model-value="syncProduct(item)"
                            />
                            <p v-if="productFor(item.product_id)" class="mt-1 text-xs text-slate-500">
                                Stok saat ini: {{ productFor(item.product_id).stock }} {{ productFor(item.product_id).unit }}
                            </p>
                        </FormField>

                        <FormField :id="`items_${index}_quantity`" label="Qty" :error="form.errors[`items.${index}.quantity`]">
                            <NumberInput :id="`items_${index}_quantity`" v-model="item.quantity" min="0.01" />
                        </FormField>

                        <FormField :id="`items_${index}_purchase_price`" label="Harga Beli" :error="form.errors[`items.${index}.purchase_price`]">
                            <CurrencyInput :id="`items_${index}_purchase_price`" v-model="item.purchase_price" />
                        </FormField>

                        <div class="lg:pt-6">
                            <IconButton label="Hapus item" variant="danger" :disabled="form.items.length === 1" @click="removeItem(index)">
                                <Trash2 class="h-4 w-4" aria-hidden="true" />
                            </IconButton>
                        </div>
                    </div>
                </div>

                <p v-if="form.errors.items" class="mt-2 text-sm text-red-600">{{ form.errors.items }}</p>

                <div class="mt-5 flex justify-end">
                    <div class="w-full max-w-sm rounded-md bg-slate-50 p-4 text-sm">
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
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <AppButton href="/purchases" variant="secondary">Batal</AppButton>
                <AppButton type="submit" :loading="form.processing">Simpan Pembelian</AppButton>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
