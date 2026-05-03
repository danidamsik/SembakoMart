<script setup>
import FormField from '@/Components/FormField.vue';
import AppButton from '@/Components/AppButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-bold text-slate-900">Ubah Password</h2>
            <p class="mt-1 text-sm text-slate-500">
                Gunakan password yang panjang dan acak agar akun tetap aman.
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-5">
            <FormField id="current_password" label="Password Saat Ini" :error="form.errors.current_password">
                <TextInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    type="password"
                    class="block w-full"
                    autocomplete="current-password"
                />
            </FormField>

            <FormField id="password" label="Password Baru" :error="form.errors.password">
                <TextInput
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    type="password"
                    class="block w-full"
                    autocomplete="new-password"
                />
            </FormField>

            <FormField id="password_confirmation" label="Konfirmasi Password" :error="form.errors.password_confirmation">
                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    class="block w-full"
                    autocomplete="new-password"
                />
            </FormField>

            <div class="flex items-center gap-4">
                <AppButton type="submit" :loading="form.processing">Simpan</AppButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p v-if="form.recentlySuccessful" class="text-sm text-slate-500">Tersimpan.</p>
                </Transition>
            </div>
        </form>
    </section>
</template>
