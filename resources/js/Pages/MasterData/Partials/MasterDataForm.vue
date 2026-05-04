<script setup>
import AppButton from '@/Components/AppButton.vue';
import FormField from '@/Components/FormField.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    resource: {
        type: Object,
        required: true,
    },
    submitLabel: {
        type: String,
        default: 'Simpan',
    },
    cancelHref: {
        type: String,
        default: '',
    },
});

defineEmits(['submit', 'cancel']);

const fieldError = (form, key) => form.errors[key];
</script>

<template>
    <form class="space-y-5" @submit.prevent="$emit('submit')">
        <div class="grid gap-5 md:grid-cols-2">
            <FormField
                v-for="field in resource.fields"
                :id="field.key"
                :key="field.key"
                :label="field.label"
                :error="fieldError(form, field.key)"
                :class="{ 'md:col-span-2': field.type === 'textarea' }"
            >
                <TextareaInput
                    v-if="field.type === 'textarea'"
                    :id="field.key"
                    v-model="form[field.key]"
                />
                <SelectInput
                    v-else-if="field.type === 'boolean'"
                    :id="field.key"
                    v-model="form[field.key]"
                    :options="[
                        { value: 1, label: 'Active' },
                        { value: 0, label: 'Inactive' },
                    ]"
                />
                <TextInput
                    v-else
                    :id="field.key"
                    v-model="form[field.key]"
                    class="block w-full"
                    :required="field.required"
                />
            </FormField>
        </div>

        <div class="flex justify-end gap-2">
            <AppButton type="button" variant="secondary" :href="cancelHref || null" @click="$emit('cancel')">Batal</AppButton>
            <AppButton type="submit" :loading="form.processing">{{ submitLabel }}</AppButton>
        </div>
    </form>
</template>
