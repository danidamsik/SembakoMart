<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import MasterDataForm from '@/Pages/MasterData/Partials/MasterDataForm.vue';

const props = defineProps({
    resource: { type: Object, required: true },
    item: { type: Object, default: null },
});

const initial = {};
props.resource.fields.forEach((field) => {
    const value = props.item?.[field.key] ?? field.default ?? '';
    initial[field.key] = field.type === 'boolean' ? (value ? 1 : 0) : value;
});

const form = useForm(initial);
const isEdit = computed(() => Boolean(props.item));
const title = computed(() => `${isEdit.value ? 'Edit' : 'Tambah'} ${props.resource.label}`);

const submit = () => {
    if (isEdit.value) {
        form.put(route(`${props.resource.name}.update`, props.item.id));
    } else {
        form.post(route(`${props.resource.name}.store`));
    }
};
</script>

<template>
    <Head :title="title" />

    <AuthenticatedLayout
        :title="title"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: resource.pluralLabel, href: route(`${resource.name}.index`) },
            { label: title },
        ]"
    >
        <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
            <MasterDataForm
                :form="form"
                :resource="resource"
                :cancel-href="route(`${resource.name}.index`)"
                @submit="submit"
            />
        </div>
    </AuthenticatedLayout>
</template>
