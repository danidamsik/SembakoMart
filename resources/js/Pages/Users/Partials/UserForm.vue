<script setup>
import AppButton from '@/Components/AppButton.vue';
import FormField from '@/Components/FormField.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    roles: {
        type: Object,
        required: true,
    },
    submitLabel: {
        type: String,
        default: 'Simpan',
    },
    requirePassword: {
        type: Boolean,
        default: true,
    },
    cancelHref: {
        type: String,
        default: '',
    },
});

defineEmits(['submit', 'cancel']);

const roleOptions = (roles) => Object.entries(roles).map(([value, label]) => ({ value, label }));
</script>

<template>
    <form class="space-y-5" @submit.prevent="$emit('submit')">
        <div class="grid gap-5 md:grid-cols-2">
            <FormField id="name" label="Nama" :error="form.errors.name">
                <TextInput id="name" v-model="form.name" class="block w-full" required />
            </FormField>

            <FormField id="email" label="Email" :error="form.errors.email">
                <TextInput id="email" v-model="form.email" type="email" class="block w-full" required />
            </FormField>

            <FormField id="role" label="Role" :error="form.errors.role">
                <SelectInput
                    id="role"
                    v-model="form.role"
                    :options="roleOptions(roles)"
                    placeholder="Pilih role"
                    required
                />
            </FormField>

            <FormField id="is_active" label="Status" :error="form.errors.is_active">
                <SelectInput
                    id="is_active"
                    v-model="form.is_active"
                    :options="[
                        { value: 1, label: 'Active' },
                        { value: 0, label: 'Inactive' },
                    ]"
                    placeholder="Pilih status"
                    required
                />
            </FormField>

            <FormField
                id="password"
                label="Password"
                :error="form.errors.password"
                :hint="requirePassword ? '' : 'Kosongkan jika tidak ingin mengganti password.'"
            >
                <TextInput
                    id="password"
                    v-model="form.password"
                    type="password"
                    class="block w-full"
                    :required="requirePassword"
                    autocomplete="new-password"
                />
            </FormField>

            <FormField id="password_confirmation" label="Konfirmasi Password" :error="form.errors.password_confirmation">
                <TextInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    type="password"
                    class="block w-full"
                    :required="requirePassword"
                    autocomplete="new-password"
                />
            </FormField>
        </div>

        <div class="flex justify-end gap-2">
            <AppButton type="button" variant="secondary" :href="cancelHref || null" @click="$emit('cancel')">Batal</AppButton>
            <AppButton type="submit" :loading="form.processing">{{ submitLabel }}</AppButton>
        </div>
    </form>
</template>
