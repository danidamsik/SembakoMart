<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    links: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>
    <nav v-if="links.length > 3" class="flex flex-wrap items-center gap-1" aria-label="Pagination">
        <template v-for="(link, index) in links" :key="`${link.label}-${index}`">
            <Link
                v-if="link.url"
                :href="link.url"
                class="rounded-md border px-3 py-1.5 text-sm transition focus-ring"
                :class="link.active ? 'border-primary-700 bg-primary-700 text-white' : 'border-slate-300 bg-white text-slate-700 hover:bg-slate-50'"
                v-html="link.label"
            />
            <span
                v-else
                class="rounded-md border border-slate-200 bg-slate-100 px-3 py-1.5 text-sm text-slate-400"
                v-html="link.label"
            />
        </template>
    </nav>
</template>
