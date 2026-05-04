<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ExpenseForm from '@/Pages/Expenses/Partials/ExpenseForm.vue';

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
            <ExpenseForm :form="form" cancel-href="/expenses" @submit="submit" />
        </div>
    </AuthenticatedLayout>
</template>
