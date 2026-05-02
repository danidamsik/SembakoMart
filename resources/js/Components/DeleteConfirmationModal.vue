<script setup>
import Modal from '@/Components/Modal.vue';
import AppButton from '@/Components/AppButton.vue';
import ErrorState from '@/Components/ErrorState.vue';

defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    title: {
        type: String,
        default: 'Hapus data',
    },
    itemName: {
        type: String,
        default: '',
    },
    processing: {
        type: Boolean,
        default: false,
    },
    blockedMessage: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['close', 'confirm']);
</script>

<template>
    <Modal :show="show" max-width="md" @close="$emit('close')">
        <div class="p-6">
            <h2 class="text-lg font-bold text-slate-900">{{ title }}</h2>
            <p class="mt-2 text-sm text-slate-600">
                Data <span class="font-semibold text-slate-900">{{ itemName || 'ini' }}</span> akan dihapus permanen.
            </p>
            <ErrorState
                v-if="blockedMessage"
                class="mt-4"
                title="Data tidak dapat dihapus"
                :message="blockedMessage"
            />
            <div class="mt-6 flex justify-end gap-2">
                <AppButton variant="secondary" :disabled="processing" @click="$emit('close')">Batal</AppButton>
                <AppButton variant="danger" :loading="processing" :disabled="Boolean(blockedMessage)" @click="$emit('confirm')">
                    Hapus
                </AppButton>
            </div>
        </div>
    </Modal>
</template>
