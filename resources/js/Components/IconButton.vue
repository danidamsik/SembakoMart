<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';

const props = defineProps({
    href: {
        type: String,
        default: null,
    },
    label: {
        type: String,
        required: true,
    },
    type: {
        type: String,
        default: 'button',
    },
    variant: {
        type: String,
        default: 'secondary',
    },
    loading: {
        type: Boolean,
        default: false,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

const component = computed(() => (props.href ? Link : 'button'));

const classes = computed(() => [
    'group relative inline-flex h-9 w-9 items-center justify-center rounded-md border transition focus-ring disabled:cursor-not-allowed disabled:opacity-60',
    {
        'border-slate-300 bg-white text-slate-700 hover:bg-slate-50': props.variant === 'secondary',
        'border-primary-700 bg-primary-700 text-white hover:bg-primary-800': props.variant === 'primary',
        'border-red-600 bg-red-600 text-white hover:bg-red-700': props.variant === 'danger',
        'border-slate-200 bg-slate-100 text-slate-700 hover:bg-slate-200': props.variant === 'ghost',
    },
]);
</script>

<template>
    <component
        :is="component"
        :href="href"
        :type="href ? undefined : type"
        :aria-label="label"
        :title="label"
        :disabled="disabled || loading"
        :class="classes"
    >
        <Loader2 v-if="loading" class="h-4 w-4 animate-spin" aria-hidden="true" />
        <slot v-else />
    </component>
</template>
