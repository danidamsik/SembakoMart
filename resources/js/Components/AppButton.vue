<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { Loader2 } from 'lucide-vue-next';

const props = defineProps({
    href: {
        type: String,
        default: null,
    },
    type: {
        type: String,
        default: 'button',
    },
    variant: {
        type: String,
        default: 'primary',
    },
    size: {
        type: String,
        default: 'md',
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
    'inline-flex items-center justify-center gap-2 rounded-md border font-semibold transition focus-ring disabled:cursor-not-allowed disabled:opacity-60',
    {
        'px-3 py-2 text-sm': props.size === 'md',
        'px-2.5 py-1.5 text-xs': props.size === 'sm',
        'px-4 py-2.5 text-base': props.size === 'lg',
    },
    {
        'border-primary-700 bg-primary-700 text-white hover:bg-primary-800': props.variant === 'primary',
        'border-slate-300 bg-white text-slate-700 hover:bg-slate-50': props.variant === 'secondary',
        'border-red-600 bg-red-600 text-white hover:bg-red-700': props.variant === 'danger',
        'border-amber-500 bg-amber-500 text-white hover:bg-amber-600': props.variant === 'warning',
        'border-slate-200 bg-slate-100 text-slate-700 hover:bg-slate-200': props.variant === 'ghost',
    },
]);
</script>

<template>
    <component
        :is="component"
        :href="href"
        :type="href ? undefined : type"
        :disabled="disabled || loading"
        :class="classes"
    >
        <Loader2 v-if="loading" class="h-4 w-4 animate-spin" aria-hidden="true" />
        <slot />
    </component>
</template>
