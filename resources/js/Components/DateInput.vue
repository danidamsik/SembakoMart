<script setup>
defineProps({
    modelValue: {
        type: String,
        default: '',
    },
});

defineEmits(['update:modelValue']);
</script>

<template>
    <input
        type="date"
        :value="modelValue"
        class="block w-full rounded-md border-slate-300 text-sm shadow-sm focus:border-primary-700 focus:ring-primary-700"
        @input="$emit('update:modelValue', $event.target.value)"
    />
</template>
