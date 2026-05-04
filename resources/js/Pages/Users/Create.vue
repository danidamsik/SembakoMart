<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserForm from '@/Pages/Users/Partials/UserForm.vue';

defineProps({
    roles: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: '',
    email: '',
    role: 'employee',
    is_active: 1,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('users.store'));
};
</script>

<template>
    <Head title="Tambah Pengguna" />

    <AuthenticatedLayout
        title="Tambah Pengguna"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Manajemen Pengguna', href: '/users' },
            { label: 'Tambah Pengguna' },
        ]"
    >
        <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
            <UserForm :form="form" :roles="roles" submit-label="Simpan Pengguna" cancel-href="/users" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
