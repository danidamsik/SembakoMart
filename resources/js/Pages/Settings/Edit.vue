<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import FormField from '@/Components/FormField.vue';
import NumberInput from '@/Components/NumberInput.vue';
import SelectInput from '@/Components/SelectInput.vue';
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
        currency: valueOf('currency', 'IDR'),
        timezone: valueOf('timezone', 'Asia/Makassar'),
        report_export_formats: valueOf('report_export_formats', 'pdf,xlsx'),
        upload_max_file_size_mb: valueOf('upload_max_file_size_mb', 2),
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
            Simpan konfigurasi non-sensitif untuk toko, nota, pagination, currency, timezone, dan upload.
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

                    <FormField id="dashboard_table_per_page" label="Pagination Dashboard" :error="error('dashboard_table_per_page')">
                        <NumberInput id="dashboard_table_per_page" v-model="form.settings.dashboard_table_per_page" min="5" step="1" />
                    </FormField>

                    <FormField id="currency" label="Currency" :error="error('currency')">
                        <SelectInput
                            id="currency"
                            v-model="form.settings.currency"
                            :options="[{ value: 'IDR', label: 'IDR' }]"
                            placeholder="Pilih currency"
                        />
                    </FormField>

                    <FormField id="timezone" label="Timezone" :error="error('timezone')">
                        <SelectInput
                            id="timezone"
                            v-model="form.settings.timezone"
                            :options="[
                                { value: 'Asia/Makassar', label: 'Asia/Makassar' },
                                { value: 'Asia/Singapore', label: 'Asia/Singapore' },
                            ]"
                            placeholder="Pilih timezone"
                        />
                    </FormField>

                    <FormField id="report_export_formats" label="Format Export" :error="error('report_export_formats')">
                        <TextInput id="report_export_formats" v-model="form.settings.report_export_formats" class="block w-full" />
                    </FormField>

                    <FormField id="upload_max_file_size_mb" label="Batas Upload Gambar" :error="error('upload_max_file_size_mb')" hint="Maksimal MVP: 2 MB">
                        <NumberInput id="upload_max_file_size_mb" v-model="form.settings.upload_max_file_size_mb" min="1" max="2" step="1" />
                    </FormField>
                </div>
            </section>

            <div class="flex justify-end">
                <AppButton type="submit" :loading="form.processing">Simpan Settings</AppButton>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
