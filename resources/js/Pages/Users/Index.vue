<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Edit, Plus, Trash2, Users } from 'lucide-vue-next';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AppButton from '@/Components/AppButton.vue';
import Badge from '@/Components/Badge.vue';
import DataTable from '@/Components/DataTable.vue';
import DeleteConfirmationModal from '@/Components/DeleteConfirmationModal.vue';
import EmptyState from '@/Components/EmptyState.vue';
import IconButton from '@/Components/IconButton.vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    users: {
        type: Object,
        required: true,
    },
});

const selectedUser = ref(null);
const deleteForm = useForm({});

const columns = [
    { key: 'name', label: 'Nama' },
    { key: 'email', label: 'Email' },
    { key: 'role_label', label: 'Role' },
    { key: 'is_active', label: 'Status' },
    { key: 'operational_count', label: 'Data Operasional', align: 'right' },
    { key: 'actions', label: 'Aksi', align: 'right' },
];

const rows = computed(() => props.users.data ?? []);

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
            <AppButton href="/users/create">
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
                    <IconButton :href="route('users.edit', row.id)" label="Edit pengguna">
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
            action-href="/users/create"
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
    </AuthenticatedLayout>
</template>
