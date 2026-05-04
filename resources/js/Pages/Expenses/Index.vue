<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Edit, Plus, Search, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import DataTable from '@/Components/DataTable.vue';
import DateInput from '@/Components/DateInput.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import FormField from '@/Components/FormField.vue';
import IconButton from '@/Components/IconButton.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import SelectInput from '@/Components/SelectInput.vue';
import ExpenseForm from '@/Pages/Expenses/Partials/ExpenseForm.vue';

const props = defineProps({
    expenses: { type: Object, required: true },
    filters: { type: Object, default: () => ({}) },
    categories: { type: Array, default: () => [] },
});

const rows = computed(() => props.expenses.data ?? []);
const selectedExpense = ref(null);
const editedExpense = ref(null);
const expenseModalMode = ref(null);
const deleteForm = useForm({});
const filterForm = ref({
    category: props.filters.category ?? '',
    date_from: props.filters.date_from ?? '',
    date_to: props.filters.date_to ?? '',
});
const today = new Date().toISOString().slice(0, 10);

const expenseFormData = (expense = null) => ({
    expense_date: expense?.expense_date ?? today,
    category: expense?.category ?? '',
    description: expense?.description ?? '',
    amount: expense?.amount ?? 0,
});

const expenseForm = useForm(expenseFormData());
const isExpenseEdit = computed(() => expenseModalMode.value === 'edit');
const expenseFormTitle = computed(() => `${isExpenseEdit.value ? 'Edit' : 'Tambah'} Pengeluaran`);

const columns = [
    { key: 'expense_date', label: 'Tanggal' },
    { key: 'category', label: 'Kategori' },
    { key: 'description', label: 'Deskripsi' },
    { key: 'amount', label: 'Nominal', align: 'right' },
    { key: 'user', label: 'User' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const formatCurrency = (value) => new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
}).format(Number(value ?? 0));

const applyFilters = () => {
    router.get('/expenses', filterForm.value, { preserveState: true, replace: true });
};

const resetFilters = () => {
    filterForm.value = { category: '', date_from: '', date_to: '' };
    router.get('/expenses', {}, { preserveState: true, replace: true });
};

const fillExpenseForm = (expense = null) => {
    Object.entries(expenseFormData(expense)).forEach(([key, value]) => {
        expenseForm[key] = value;
    });
    expenseForm.clearErrors();
};

const openCreateExpense = () => {
    editedExpense.value = null;
    fillExpenseForm();
    expenseModalMode.value = 'create';
};

const openEditExpense = (expense) => {
    editedExpense.value = expense;
    fillExpenseForm(expense);
    expenseModalMode.value = 'edit';
};

const closeExpenseModal = () => {
    expenseModalMode.value = null;
    editedExpense.value = null;
    expenseForm.clearErrors();
};

const submitExpenseForm = () => {
    const options = {
        preserveScroll: true,
        onSuccess: closeExpenseModal,
    };

    if (isExpenseEdit.value) {
        expenseForm.put(route('expenses.update', editedExpense.value.id), options);
    } else {
        expenseForm.post(route('expenses.store'), options);
    }
};

const confirmDelete = (expense) => {
    selectedExpense.value = expense;
    deleteForm.clearErrors();
};

const destroyExpense = () => {
    deleteForm.delete(route('expenses.destroy', selectedExpense.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedExpense.value = null;
        },
    });
};
</script>

<template>
    <Head title="Pengeluaran" />

    <AuthenticatedLayout
        title="Pengeluaran"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Pengeluaran' },
        ]"
    >
        <template #description>
            Kelola biaya operasional toko berdasarkan tanggal, kategori, dan nominal.
        </template>

        <template #actions>
            <AppButton @click="openCreateExpense">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Tambah Pengeluaran
            </AppButton>
        </template>

        <form class="mb-4 rounded-md border border-slate-200 bg-white p-4" @submit.prevent="applyFilters">
            <div class="grid gap-3 sm:grid-cols-2 md:grid-cols-[1fr_180px_180px_auto] md:items-end">
                <FormField id="category" label="Kategori">
                    <SelectInput
                        id="category"
                        v-model="filterForm.category"
                        :options="categories.map((category) => ({ value: category, label: category }))"
                        placeholder="Semua kategori"
                    />
                </FormField>
                <FormField id="date_from" label="Dari">
                    <DateInput id="date_from" v-model="filterForm.date_from" />
                </FormField>
                <FormField id="date_to" label="Sampai">
                    <DateInput id="date_to" v-model="filterForm.date_to" />
                </FormField>
                <div class="flex gap-2">
                    <AppButton type="submit">
                        <Search class="h-4 w-4" aria-hidden="true" />
                        Filter
                    </AppButton>
                    <AppButton type="button" variant="secondary" @click="resetFilters">Reset</AppButton>
                </div>
            </div>
        </form>

        <DataTable v-if="rows.length" :columns="columns" :rows="rows">
            <template #cell-description="{ value }">
                <span class="block max-w-md truncate" :title="value">{{ value || '-' }}</span>
            </template>
            <template #cell-amount="{ value }">{{ formatCurrency(value) }}</template>
            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-2">
                    <IconButton label="Edit pengeluaran" @click="openEditExpense(row)">
                        <Edit class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                    <IconButton label="Hapus pengeluaran" variant="danger" @click="confirmDelete(row)">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                </div>
            </template>
        </DataTable>

        <EmptyState
            v-else
            title="Belum ada pengeluaran"
            description="Data pengeluaran akan tampil setelah dibuat."
            action-label="Tambah Pengeluaran"
            @action="openCreateExpense"
        />

        <div class="mt-4">
            <Pagination :links="expenses.links" />
        </div>

        <DeleteConfirmationModal
            :show="Boolean(selectedExpense)"
            title="Hapus pengeluaran"
            :item-name="selectedExpense ? `${selectedExpense.category} - ${formatCurrency(selectedExpense.amount)}` : ''"
            :processing="deleteForm.processing"
            @close="selectedExpense = null"
            @confirm="destroyExpense"
        />

        <Modal :show="Boolean(expenseModalMode)" max-width="lg" @close="closeExpenseModal">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-lg font-bold text-slate-900">{{ expenseFormTitle }}</h2>
            </div>
            <div class="px-6 py-5">
                <ExpenseForm
                    :form="expenseForm"
                    :submit-label="isExpenseEdit ? 'Simpan Perubahan' : 'Simpan Pengeluaran'"
                    @cancel="closeExpenseModal"
                    @submit="submitExpenseForm"
                />
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
