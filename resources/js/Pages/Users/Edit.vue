<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserForm from '@/Pages/Users/Partials/UserForm.vue';

const props = defineProps({
    managedUser: {
        type: Object,
        required: true,
    },
    roles: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: props.managedUser.name,
    email: props.managedUser.email,
    role: props.managedUser.role,
    is_active: props.managedUser.is_active ? 1 : 0,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.put(route('users.update', props.managedUser.id));
};
</script>

<template>
    <Head title="Edit Pengguna" />

    <AuthenticatedLayout
        title="Edit Pengguna"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Manajemen Pengguna', href: '/users' },
            { label: managedUser.name },
        ]"
    >
        <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
            <UserForm
                :form="form"
                :roles="roles"
                submit-label="Simpan Perubahan"
                :require-password="false"
                cancel-href="/users"
                @submit="submit"
            />
        </div>
    </AuthenticatedLayout>
</template>
