<script setup>
defineProps({
    modelValue: {
        type: [String, Number],
        default: '',
    },
    rows: {
        type: Number,
        default: 3,
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <textarea
        :value="modelValue"
        :rows="rows"
        class="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-primary-700 focus:ring-primary-700"
        @input="$emit('update:modelValue', $event.target.value)"
    />
</template>
