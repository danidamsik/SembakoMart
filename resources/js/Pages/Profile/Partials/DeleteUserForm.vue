<script setup>
import AppButton from '@/Components/AppButton.vue';
import FormField from '@/Components/FormField.vue';
import Modal from '@/Components/Modal.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.reset();
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-bold text-slate-900">Hapus Akun</h2>
            <p class="mt-1 text-sm text-slate-500">
                Setelah akun dihapus, semua data akan hilang secara permanen. Pastikan Anda sudah menyimpan data yang diperlukan.
            </p>
        </header>

        <AppButton variant="danger" @click="confirmUserDeletion">Hapus Akun</AppButton>

        <Modal :show="confirmingUserDeletion" max-width="md" @close="closeModal">
            <div class="p-6">
                <h2 class="text-lg font-bold text-slate-900">
                    Yakin ingin menghapus akun?
                </h2>

                <p class="mt-2 text-sm text-slate-600">
                    Semua data akan dihapus secara permanen. Masukkan password untuk mengkonfirmasi.
                </p>

                <div class="mt-4">
                    <FormField id="delete_password" label="Password" :error="form.errors.password" class="max-w-sm">
                        <TextInput
                            id="delete_password"
                            ref="passwordInput"
                            v-model="form.password"
                            type="password"
                            class="block w-full"
                            placeholder="Password"
                            @keyup.enter="deleteUser"
                        />
                    </FormField>
                </div>

                <div class="mt-6 flex justify-end gap-2">
                    <AppButton variant="secondary" @click="closeModal">Batal</AppButton>
                    <AppButton
                        variant="danger"
                        :loading="form.processing"
                        @click="deleteUser"
                    >
                        Hapus Akun
                    </AppButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
