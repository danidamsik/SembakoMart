<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Edit, Plus, Trash2 } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import IconButton from '@/Components/IconButton.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import MasterDataForm from '@/Pages/MasterData/Partials/MasterDataForm.vue';

const props = defineProps({
    resource: { type: Object, required: true },
    items: { type: Object, required: true },
    canManage: { type: Boolean, default: false },
    canCreate: { type: Boolean, default: null },
    canEdit: { type: Boolean, default: null },
    canDelete: { type: Boolean, default: true },
});

const rows = computed(() => props.items.data ?? []);
const mayCreate = computed(() => props.canCreate ?? props.canManage);
const mayEdit = computed(() => props.canEdit ?? props.canManage);
const mayDelete = computed(() => props.canDelete && props.canManage);
const selectedItem = ref(null);
const formMode = ref(null);
const editedItem = ref(null);
const deleteForm = useForm({});

const routeName = (action, id = null) => id
    ? route(`${props.resource.name}.${action}`, id)
    : route(`${props.resource.name}.${action}`);

const fieldValue = (field, item = null) => {
    const value = item?.[field.key] ?? field.default ?? '';

    return field.type === 'boolean' ? (value ? 1 : 0) : value;
};

const formData = (item = null) => {
    const data = {};

    props.resource.fields.forEach((field) => {
        data[field.key] = fieldValue(field, item);
    });

    return data;
};

const itemForm = useForm(formData());
const isEditMode = computed(() => formMode.value === 'edit');
const formTitle = computed(() => `${isEditMode.value ? 'Edit' : 'Tambah'} ${props.resource.label}`);

const fillForm = (item = null) => {
    Object.entries(formData(item)).forEach(([key, value]) => {
        itemForm[key] = value;
    });
    itemForm.clearErrors();
};

const openCreateModal = () => {
    editedItem.value = null;
    fillForm();
    formMode.value = 'create';
};

const openEditModal = (item) => {
    editedItem.value = item;
    fillForm(item);
    formMode.value = 'edit';
};

const closeFormModal = () => {
    formMode.value = null;
    editedItem.value = null;
    itemForm.clearErrors();
};

const submitForm = () => {
    const options = {
        preserveScroll: true,
        onSuccess: closeFormModal,
    };

    if (isEditMode.value) {
        itemForm.put(routeName('update', editedItem.value.id), options);
    } else {
        itemForm.post(routeName('store'), options);
    }
};

const confirmDelete = (item) => {
    selectedItem.value = item;
    deleteForm.clearErrors();
};

const destroyItem = () => {
    deleteForm.delete(routeName('destroy', selectedItem.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedItem.value = null;
        },
    });
};
</script>

<template>
    <Head :title="resource.pluralLabel" />

    <AuthenticatedLayout
        :title="resource.pluralLabel"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: resource.pluralLabel },
        ]"
    >
        <template #description>{{ resource.description }}</template>

        <template v-if="mayCreate" #actions>
            <AppButton @click="openCreateModal">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Tambah {{ resource.label }}
            </AppButton>
        </template>

        <DataTable
            v-if="rows.length"
            :columns="resource.columns"
            :rows="rows"
            :empty-title="`Belum ada ${resource.pluralLabel}`"
        >
            <template #cell-is_active="{ value }">
                <Badge :variant="value ? 'active' : 'inactive'">{{ value ? 'Active' : 'Inactive' }}</Badge>
            </template>

            <template #cell-actions="{ row }">
                <div v-if="mayEdit || mayDelete" class="flex justify-end gap-2">
                    <IconButton v-if="mayEdit" :label="`Edit ${resource.label}`" @click="openEditModal(row)">
                        <Edit class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                    <IconButton v-if="mayDelete" :label="`Hapus ${resource.label}`" variant="danger" @click="confirmDelete(row)">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                </div>
                <span v-else class="text-sm text-slate-400">Lihat</span>
            </template>
        </DataTable>

        <EmptyState
            v-else
            :title="`Belum ada ${resource.pluralLabel}`"
            :description="`Data ${resource.pluralLabel.toLowerCase()} akan tampil di sini.`"
            :action-label="mayCreate ? `Tambah ${resource.label}` : ''"
            @action="openCreateModal"
        />

        <div class="mt-4">
            <Pagination :links="items.links" />
        </div>

        <DeleteConfirmationModal
            :show="Boolean(selectedItem)"
            :item-name="selectedItem?.name"
            :processing="deleteForm.processing"
            :blocked-message="deleteForm.errors.item"
            @close="selectedItem = null"
            @confirm="destroyItem"
        />

        <Modal :show="Boolean(formMode)" max-width="lg" @close="closeFormModal">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-lg font-bold text-slate-900">{{ formTitle }}</h2>
            </div>
            <div class="px-6 py-5">
                <MasterDataForm
                    :form="itemForm"
                    :resource="resource"
                    :submit-label="isEditMode ? 'Simpan Perubahan' : 'Simpan'"
                    @cancel="closeFormModal"
                    @submit="submitForm"
                />
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
