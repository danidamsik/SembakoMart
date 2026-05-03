<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi Email" />

        <h2 class="mb-1 text-lg font-bold text-slate-900">Verifikasi Email</h2>
        <p class="mb-5 text-sm text-slate-500">
            Terima kasih telah mendaftar! Silakan verifikasi email Anda dengan mengklik link yang kami kirim. Jika belum menerima, kami akan mengirim ulang.
        </p>

        <div v-if="verificationLinkSent" class="mb-4 rounded-md bg-green-50 px-3 py-2 text-sm font-medium text-green-700">
            Link verifikasi baru telah dikirim ke email Anda.
        </div>

        <form @submit.prevent="submit">
            <div class="flex items-center justify-between">
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Kirim Ulang Email
                </PrimaryButton>

                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="text-sm text-primary-700 hover:text-primary-800 hover:underline rounded-md focus:outline-none focus-ring"
                >
                    Log Out
                </Link>
            </div>
        </form>
    </GuestLayout>
</template>
