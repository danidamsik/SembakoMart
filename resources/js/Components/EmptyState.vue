<script setup>
import AppButton from '@/Components/AppButton.vue';

const props = defineProps({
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

const emit = defineEmits(['action']);

const runAction = () => {
    if (! props.actionHref) {
        emit('action');
    }
};
</script>

<template>
    <div class="rounded-md border border-dashed border-slate-300 bg-white px-6 py-10 text-center">
        <div class="mx-auto flex h-11 w-11 items-center justify-center rounded-full bg-primary-50 text-primary-700">
            <slot name="icon" />
        </div>
        <h3 class="mt-4 text-base font-semibold text-slate-900">{{ title }}</h3>
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">{{ description }}</p>
        <div v-if="actionLabel" class="mt-5">
            <AppButton :href="actionHref || null" @click="runAction">{{ actionLabel }}</AppButton>
        </div>
    </div>
</template>
