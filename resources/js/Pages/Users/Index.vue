<script setup>
import { computed, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { Edit, Plus, Trash2, Users } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import IconButton from '@/Components/IconButton.vue';
import Modal from '@/Components/Modal.vue';
import Pagination from '@/Components/Pagination.vue';
import UserForm from '@/Pages/Users/Partials/UserForm.vue';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
    roles: {
        type: Object,
        required: true,
    },
});

const selectedUser = ref(null);
const editedUser = ref(null);
const userModalMode = ref(null);
const deleteForm = useForm({});

const userFormData = (user = null) => ({
    name: user?.name ?? '',
    email: user?.email ?? '',
    role: user?.role ?? 'employee',
    is_active: user ? (user.is_active ? 1 : 0) : 1,
    password: '',
    password_confirmation: '',
});

const userForm = useForm(userFormData());
const isUserEdit = computed(() => userModalMode.value === 'edit');
const userFormTitle = computed(() => `${isUserEdit.value ? 'Edit' : 'Tambah'} Pengguna`);

const columns = [
    { key: 'name', label: 'Nama' },
    { key: 'email', label: 'Email' },
    { key: 'role_label', label: 'Role' },
    { key: 'is_active', label: 'Status' },
    { key: 'operational_count', label: 'Data Operasional', align: 'right' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const rows = computed(() => props.users.data ?? []);

const fillUserForm = (user = null) => {
    Object.entries(userFormData(user)).forEach(([key, value]) => {
        userForm[key] = value;
    });
    userForm.clearErrors();
};

const openCreateUser = () => {
    editedUser.value = null;
    fillUserForm();
    userModalMode.value = 'create';
};

const openEditUser = (user) => {
    editedUser.value = user;
    fillUserForm(user);
    userModalMode.value = 'edit';
};

const closeUserModal = () => {
    userModalMode.value = null;
    editedUser.value = null;
    userForm.clearErrors();
};

const submitUserForm = () => {
    const options = {
        preserveScroll: true,
        onSuccess: closeUserModal,
    };

    if (isUserEdit.value) {
        userForm.put(route('users.update', editedUser.value.id), options);
    } else {
        userForm.post(route('users.store'), options);
    }
};

const confirmDelete = (user) => {
    selectedUser.value = user;
    deleteForm.clearErrors();
};

const destroyUser = () => {
    deleteForm.delete(route('users.destroy', selectedUser.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            selectedUser.value = null;
        },
    });
};
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <AuthenticatedLayout
        title="Manajemen Pengguna"
        :breadcrumbs="[
            { label: 'Dashboard', href: '/dashboard' },
            { label: 'Manajemen Pengguna' },
        ]"
    >
        <template #description>
            Super Admin dapat membuat, mengubah, menonaktifkan, dan menghapus akun yang belum memiliki data operasional.
        </template>

        <template #actions>
            <AppButton @click="openCreateUser">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Tambah Pengguna
            </AppButton>
        </template>

        <DataTable
            v-if="rows.length"
            :columns="columns"
            :rows="rows"
            empty-title="Belum ada pengguna"
            empty-description="Pengguna internal akan tampil di sini."
        >
            <template #cell-role_label="{ row, value }">
                <Badge :variant="row.role === 'super_admin' ? 'super-admin' : row.role">{{ value }}</Badge>
            </template>

            <template #cell-is_active="{ value }">
                <Badge :variant="value ? 'active' : 'inactive'">{{ value ? 'Active' : 'Inactive' }}</Badge>
            </template>

            <template #cell-actions="{ row }">
                <div class="flex justify-end gap-2">
                    <IconButton label="Edit pengguna" @click="openEditUser(row)">
                        <Edit class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                    <IconButton label="Hapus pengguna" variant="danger" @click="confirmDelete(row)">
                        <Trash2 class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                </div>
            </template>
        </DataTable>

        <EmptyState
            v-else
            title="Belum ada pengguna"
            description="Buat akun internal untuk mulai membagi akses kerja."
            action-label="Tambah Pengguna"
            @action="openCreateUser"
        >
            <template #icon>
                <Users class="h-5 w-5" aria-hidden="true" />
            </template>
        </EmptyState>

        <div class="mt-4">
            <Pagination :links="users.links" />
        </div>

        <DeleteConfirmationModal
            :show="Boolean(selectedUser)"
            :item-name="selectedUser?.name"
            :processing="deleteForm.processing"
            :blocked-message="deleteForm.errors.user || (selectedUser && !selectedUser.can_delete ? 'Pengguna yang sudah memiliki data operasional tidak dapat dihapus.' : '')"
            @close="selectedUser = null"
            @confirm="destroyUser"
        />

        <Modal :show="Boolean(userModalMode)" max-width="2xl" @close="closeUserModal">
            <div class="border-b border-slate-200 px-6 py-4">
                <h2 class="text-lg font-bold text-slate-900">{{ userFormTitle }}</h2>
            </div>
            <div class="px-6 py-5">
                <UserForm
                    :form="userForm"
                    :roles="roles"
                    :submit-label="isUserEdit ? 'Simpan Perubahan' : 'Simpan Pengguna'"
                    :require-password="!isUserEdit"
                    @cancel="closeUserModal"
                    @submit="submitUserForm"
                />
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
