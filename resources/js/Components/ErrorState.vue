<script setup>
import { AlertTriangle } from 'lucide-vue-next';

defineProps({
    title: {
        type: String,
        default: 'Terjadi kesalahan',
    },
    message: {
        type: String,
        default: 'Silakan coba lagi beberapa saat lagi.',
    },
});
</script>

<template>
    <div class="rounded-md border border-red-200 bg-red-50 p-4 text-red-800">
        <div class="flex gap-3">
            <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
            <div>
                <p class="text-sm font-semibold">{{ title }}</p>
                <p class="mt-1 text-sm text-red-700">{{ message }}</p>
            </div>
        </div>
    </div>
</template>
