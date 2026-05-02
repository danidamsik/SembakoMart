<script setup>
defineProps({
    columns: {
        type: Array,
        default: () => [],
    },
    rows: {
        type: Array,
        default: () => [],
    },
    emptyTitle: {
        type: String,
        default: 'Data belum tersedia',
    },
    emptyDescription: {
        type: String,
        default: 'Data akan tampil setelah dibuat.',
    },
});
</script>

<template>
    <div class="overflow-hidden rounded-md border border-slate-200 bg-white">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            scope="col"
                            class="whitespace-nowrap px-4 py-3 text-left text-xs font-bold uppercase tracking-wide text-slate-500"
                            :class="{ 'text-right': column.align === 'right' }"
                        >
                            {{ column.label }}
                        </th>
                    </tr>
                </thead>
                <tbody v-if="rows.length" class="divide-y divide-slate-100 bg-white">
                    <tr v-for="(row, rowIndex) in rows" :key="row.id ?? rowIndex" class="hover:bg-slate-50">
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            class="whitespace-nowrap px-4 py-3 text-slate-700"
                            :class="{ 'text-right tabular-nums': column.align === 'right' }"
                        >
                            <slot :name="`cell-${column.key}`" :row="row" :value="row[column.key]">
                                {{ row[column.key] }}
                            </slot>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="!rows.length" class="px-4 py-10 text-center">
            <p class="text-sm font-semibold text-slate-700">{{ emptyTitle }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ emptyDescription }}</p>
        </div>
    </div>
</template>
