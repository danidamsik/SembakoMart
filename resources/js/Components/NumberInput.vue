<script setup>
defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    min: {
        type: [String, Number],
        default: 0,
    },
    step: {
        type: [String, Number],
        default: '0.01',
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <input
        type="number"
        :value="modelValue"
        :min="min"
        :step="step"
        class="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-primary-700 focus:ring-primary-700"
        @input="$emit('update:modelValue', $event.target.value)"
    />
</template>
