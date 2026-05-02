<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import CurrencyInput from '@/Components/CurrencyInput.vue';
import DateInput from '@/Components/DateInput.vue';
import FormField from '@/Components/FormField.vue';
import TextInput from '@/Components/TextInput.vue';
import TextareaInput from '@/Components/TextareaInput.vue';

const props = defineProps({
    expense: { type: Object, default: null },
});

const isEdit = computed(() => Boolean(props.expense));
const title = computed(() => `${isEdit.value ? 'Edit' : 'Tambah'} Pengeluaran`);
const today = new Date().toISOString().slice(0, 10);

const form = useForm({
    expense_date: props.expense?.expense_date ?? today,
    category: props.expense?.category ?? '',
    description: props.expense?.description ?? '',
    amount: props.expense?.amount ?? 0,
});

const submit = () => {
    if (isEdit.value) {
        form.put(route('expenses.update', props.expense.id));
    } else {
        form.post(route('expenses.store'));
    }
};
</script>

<template>
    <Head :title="title" />

    <AuthenticatedLayout
        :title="title"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Pengeluaran', href: '/expenses' },
            { label: title },
        ]"
    >
        <template #description>
            Nominal pengeluaran wajib lebih dari 0 dan perubahan akan dicatat ke activity log.
        </template>

        <div class="rounded-md border border-slate-200 bg-white p-6 shadow-sm">
            <form class="space-y-5" @submit.prevent="submit">
                <div class="grid gap-5 md:grid-cols-2">
                    <FormField id="expense_date" label="Tanggal" :error="form.errors.expense_date">
                        <DateInput id="expense_date" v-model="form.expense_date" required />
                    </FormField>

                    <FormField id="amount" label="Nominal" :error="form.errors.amount">
                        <CurrencyInput id="amount" v-model="form.amount" required />
                    </FormField>

                    <FormField id="category" label="Kategori" :error="form.errors.category" class="md:col-span-2">
                        <TextInput id="category" v-model="form.category" class="block w-full" placeholder="Contoh: Listrik, Plastik, Transportasi" required />
                    </FormField>

                    <FormField id="description" label="Deskripsi" :error="form.errors.description" class="md:col-span-2">
                        <TextareaInput id="description" v-model="form.description" />
                    </FormField>
                </div>

                <div class="flex justify-end gap-2">
                    <AppButton href="/expenses" variant="secondary">Batal</AppButton>
                    <AppButton type="submit" :loading="form.processing">Simpan Pengeluaran</AppButton>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
