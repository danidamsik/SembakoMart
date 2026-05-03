<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});
</script>

<template>
    <Head title="Profile" />

    <AuthenticatedLayout
        title="Profile"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Profile' },
        ]"
    >
        <template #description>
            Kelola informasi profil, password, dan akun Anda.
        </template>

        <div class="space-y-6">
            <div class="rounded-md border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <UpdateProfileInformationForm
                    :must-verify-email="mustVerifyEmail"
                    :status="status"
                    class="max-w-xl"
                />
            </div>

            <div class="rounded-md border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <UpdatePasswordForm class="max-w-xl" />
            </div>

            <div class="rounded-md border border-slate-200 bg-white p-4 shadow-sm sm:p-6">
                <DeleteUserForm class="max-w-xl" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
