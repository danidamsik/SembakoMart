<script setup>
import { Link } from '@inertiajs/vue3';
import { ChevronRight } from 'lucide-vue-next';

defineProps({
    items: {
        type: Array,
        default: () => [],
    },
    compact: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <nav
        v-if="items.length"
        class="flex items-center gap-1 overflow-x-auto text-slate-500"
        :class="compact ? 'text-xs' : 'mb-3 text-sm'"
        aria-label="Breadcrumb"
    >
        <template v-for="(item, index) in items" :key="`${item.label}-${index}`">
            <Link
                v-if="item.href && index < items.length - 1"
                :href="item.href"
                class="shrink-0 rounded-sm hover:text-primary-700 focus-ring"
            >
                {{ item.label }}
            </Link>
            <span v-else class="shrink-0 font-medium text-slate-700" aria-current="page">
                {{ item.label }}
            </span>
            <ChevronRight v-if="index < items.length - 1" class="h-4 w-4 shrink-0" aria-hidden="true" />
        </template>
    </nav>
</template>
