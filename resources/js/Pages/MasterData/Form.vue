<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import FormField from '@/Components/FormField.vue';
import SelectInput from '@/Components/SelectInput.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    resource: { type: Object, required: true },
    item: { type: Object, default: null },
});

const initial = {};
props.resource.fields.forEach((field) => {
    initial[field.key] = props.item?.[field.key] ?? field.default ?? '';
});

const form = useForm(initial);
const isEdit = computed(() => Boolean(props.item));
const title = computed(() => `${isEdit.value ? 'Edit' : 'Tambah'} ${props.resource.label}`);

const fieldError = (key) => form.errors[key];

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
            <form class="space-y-5" @submit.prevent="submit">
                <div class="grid gap-5 md:grid-cols-2">
                    <FormField
                        v-for="field in resource.fields"
                        :id="field.key"
                        :key="field.key"
                        :label="field.label"
                        :error="fieldError(field.key)"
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
                    <AppButton variant="secondary" :href="route(`${resource.name}.index`)">Batal</AppButton>
                    <AppButton type="submit" :loading="form.processing">Simpan</AppButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
