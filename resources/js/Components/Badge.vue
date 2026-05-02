<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'neutral',
    },
});

const classes = computed(() => [
    'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold',
    {
        'bg-slate-100 text-slate-700': props.variant === 'neutral',
        'bg-green-100 text-green-700': ['active', 'completed', 'safe', 'success'].includes(props.variant),
        'bg-slate-200 text-slate-700': props.variant === 'inactive',
        'bg-amber-100 text-amber-700': props.variant === 'draft',
        'bg-red-100 text-red-700': ['cancelled', 'danger', 'out'].includes(props.variant),
        'bg-orange-100 text-orange-700': props.variant === 'low-stock',
        'bg-emerald-100 text-emerald-700': props.variant === 'super-admin',
        'bg-blue-100 text-blue-700': props.variant === 'cashier',
        'bg-violet-100 text-violet-700': props.variant === 'employee',
    },
]);
</script>

<template>
    <span :class="classes">
        <slot />
    </span>
</template>
