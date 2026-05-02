<script setup>
import AppButton from '@/Components/AppButton.vue';

defineProps({
    title: {
        type: String,
        default: 'Data belum tersedia',
    },
    description: {
        type: String,
        default: 'Data akan tampil setelah dibuat.',
    },
    actionLabel: {
        type: String,
        default: '',
    },
    actionHref: {
        type: String,
        default: '',
    },
});
</script>

<template>
    <div class="rounded-md border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-primary-50 text-primary-700">
            <slot name="icon" />
        </div>
        <h3 class="mt-4 text-base font-semibold text-slate-900">{{ title }}</h3>
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">{{ description }}</p>
        <div v-if="actionLabel && actionHref" class="mt-5">
            <AppButton :href="actionHref">{{ actionLabel }}</AppButton>
        </div>
    </div>
</template>
