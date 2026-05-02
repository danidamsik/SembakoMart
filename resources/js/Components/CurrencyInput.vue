<script setup>
defineOptions({
    inheritAttrs: false,
});

defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    disabled: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <div class="relative">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-sm font-semibold text-slate-500">Rp</span>
        <input
        type="number"
        v-bind="$attrs"
        :value="modelValue"
        :disabled="disabled"
        min="0"
        step="0.01"
        class="block w-full rounded-md border-slate-300 pl-10 text-sm shadow-sm focus:border-primary-700 focus:ring-primary-700"
            @input="$emit('update:modelValue', $event.target.value)"
        />
    </div>
</template>
