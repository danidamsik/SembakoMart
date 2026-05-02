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
import Pagination from '@/Components/Pagination.vue';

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
const deleteForm = useForm({});

const routeName = (action, id = null) => id
    ? route(`${props.resource.name}.${action}`, id)
    : route(`${props.resource.name}.${action}`);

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
            <AppButton :href="routeName('create')">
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
                    <IconButton v-if="mayEdit" :href="routeName('edit', row.id)" :label="`Edit ${resource.label}`">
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
            :action-href="mayCreate ? routeName('create') : ''"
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
    </AuthenticatedLayout>
</template>
