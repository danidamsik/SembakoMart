<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import FormField from '@/Components/FormField.vue';
import NumberInput from '@/Components/NumberInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    settings: {
        type: Object,
        required: true,
    },
});

const valueOf = (key, fallback = '') => props.settings[key]?.value ?? fallback;

const form = useForm({
    settings: {
        store_name: valueOf('store_name', 'SembakoMart'),
        store_tagline: valueOf('store_tagline'),
        store_address: valueOf('store_address'),
        store_phone: valueOf('store_phone'),
        receipt_footer: valueOf('receipt_footer'),
        default_low_stock_threshold: valueOf('default_low_stock_threshold', 10),
        dashboard_table_per_page: valueOf('dashboard_table_per_page', 20),
    },
});

const submit = () => {
    form.put(route('settings.update'), {
        preserveScroll: true,
    });
};

const error = (key) => form.errors[`settings.${key}`];
</script>

<template>
    <Head title="Settings" />

    <AuthenticatedLayout
        title="Settings"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Settings' },
        ]"
    >
        <template #description>
            Simpan konfigurasi toko, nota, pagination, dan batas stok minimum.
        </template>

        <form class="space-y-6" @submit.prevent="submit">
            <section class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Profil Toko</h2>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <FormField id="store_name" label="Nama Toko" :error="error('store_name')">
                        <TextInput id="store_name" v-model="form.settings.store_name" class="block w-full" />
                    </FormField>

                    <FormField id="store_phone" label="Kontak Toko" :error="error('store_phone')">
                        <TextInput id="store_phone" v-model="form.settings.store_phone" class="block w-full" />
                    </FormField>

                    <FormField id="store_tagline" label="Tagline" :error="error('store_tagline')" class="md:col-span-2">
                        <TextInput id="store_tagline" v-model="form.settings.store_tagline" class="block w-full" />
                    </FormField>

                    <FormField id="store_address" label="Alamat" :error="error('store_address')" class="md:col-span-2">
                        <TextareaInput id="store_address" v-model="form.settings.store_address" />
                    </FormField>

                    <FormField id="receipt_footer" label="Footer Nota" :error="error('receipt_footer')" class="md:col-span-2">
                        <TextInput id="receipt_footer" v-model="form.settings.receipt_footer" class="block w-full" />
                    </FormField>
                </div>
            </section>

            <section class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
                <h2 class="text-lg font-bold text-slate-900">Operasional</h2>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <FormField id="default_low_stock_threshold" label="Default Low Stock Threshold" :error="error('default_low_stock_threshold')">
                        <NumberInput id="default_low_stock_threshold" v-model="form.settings.default_low_stock_threshold" />
                    </FormField>

                    <FormField id="dashboard_table_per_page" label="Pagination Tabel" :error="error('dashboard_table_per_page')">
                        <NumberInput id="dashboard_table_per_page" v-model="form.settings.dashboard_table_per_page" min="5" step="1" />
                    </FormField>
                </div>
            </section>

            <div class="flex justify-end">
                <AppButton type="submit" :loading="form.processing">Simpan & Terapkan</AppButton>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
