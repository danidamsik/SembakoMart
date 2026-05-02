<script setup>
defineProps({
    rows: {
        type: Number,
        default: 3,
    },
});
</script>

<template>
    <div class="animate-pulse space-y-3" aria-live="polite" aria-busy="true">
        <div v-for="row in rows" :key="row" class="h-16 rounded-md bg-slate-200" />
    </div>
</template>
