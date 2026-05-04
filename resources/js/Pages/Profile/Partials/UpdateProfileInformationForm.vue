<script setup>
import FormField from '@/Components/FormField.vue';
import AppButton from '@/Components/AppButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-bold text-slate-900">Informasi Profil</h2>
            <p class="mt-1 text-sm text-slate-500">
                Perbarui nama dan email akun Anda.
            </p>
        </header>

        <form @submit.prevent="form.patch(route('profile.update'))" class="mt-6 space-y-5">
            <FormField id="name" label="Nama" :error="form.errors.name">
                <TextInput
                    id="name"
                    type="text"
                    class="block w-full"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />
            </FormField>

            <FormField id="email" label="Email" :error="form.errors.email">
                <TextInput
                    id="email"
                    type="email"
                    class="block w-full"
                    v-model="form.email"
                    required
                    autocomplete="username"
                />
            </FormField>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="text-sm mt-2 text-slate-700">
                    Email Anda belum diverifikasi.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="underline text-sm text-primary-700 hover:text-primary-800 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-600"
                    >
                        Kirim ulang email verifikasi.
                    </Link>
                </p>

            </div>

            <div class="flex items-center gap-4">
                <AppButton type="submit" :loading="form.processing">Simpan</AppButton>
            </div>
        </form>
    </section>
</template>
