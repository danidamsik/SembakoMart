<script setup>
import { Head } from '@inertiajs/vue3';
import { BarChart3 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';

defineProps({
    reports: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Laporan" />

    <AuthenticatedLayout
        title="Laporan"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Laporan' },
        ]"
    >
        <template #description>
            Pilih jenis laporan untuk melihat data terfilter dan export.
        </template>

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <section
                v-for="item in reports"
                :key="item.key"
                class="rounded-md border border-slate-200 bg-white p-5 shadow-sm"
            >
                <div class="flex items-start gap-3">
                    <span class="flex h-10 w-10 items-center justify-center rounded-md bg-primary-50 text-primary-800">
                        <BarChart3 class="h-5 w-5" aria-hidden="true" />
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-bold text-slate-900">{{ item.title }}</h2>
                        <p class="mt-1 text-sm text-slate-500">Lihat laporan dan export PDF/XLSX.</p>
                    </div>
                </div>
                <div class="mt-4">
                    <AppButton :href="route('reports.show', item.key)" variant="secondary">Buka Laporan</AppButton>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
