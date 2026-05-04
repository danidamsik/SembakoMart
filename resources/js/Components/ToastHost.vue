<script setup>
import { onMounted, onUnmounted, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { AlertCircle, CheckCircle2, Info, X, TriangleAlert } from 'lucide-vue-next';
import IconButton from '@/Components/IconButton.vue';

const toasts = ref([]);
const page = usePage();

const icons = {
    success: CheckCircle2,
    error: AlertCircle,
    warning: TriangleAlert,
    info: Info,
};

const classes = {
    success: 'border-green-200 bg-green-50 text-green-800',
    error: 'border-red-200 bg-red-50 text-red-800',
    warning: 'border-amber-200 bg-amber-50 text-amber-800',
    info: 'border-blue-200 bg-blue-50 text-blue-800',
};

const flashTypes = {
    success: 'success',
    error: 'error',
    warning: 'warning',
    info: 'info',
    status: 'success',
};

const statusMessages = {
    'verification-link-sent': 'Link verifikasi baru sudah dikirim ke email Anda.',
};

const makeId = () => crypto.randomUUID?.() ?? `${Date.now()}-${Math.random()}`;

const remove = (id) => {
    toasts.value = toasts.value.filter((toast) => toast.id !== id);
};

const add = (event) => {
    const detail = event.detail ?? {};
    const message = statusMessages[detail.message] ?? detail.message ?? detail.title ?? '';
    const title = detail.title ?? '';

    if (!message && !title) {
        return;
    }

    const toast = {
        id: makeId(),
        type: detail.type ?? 'info',
        title,
        message,
        duration: detail.duration ?? 4000,
    };

    toasts.value.push(toast);

    if (toast.duration > 0) {
        window.setTimeout(() => remove(toast.id), toast.duration);
    }
};

onMounted(() => window.addEventListener('sembako:toast', add));
onUnmounted(() => window.removeEventListener('sembako:toast', add));

watch(
    () => page.props.flash,
    (flash) => {
        Object.entries(flashTypes).forEach(([key, type]) => {
            if (flash?.[key]) {
                add({ detail: { type, message: flash[key] } });
            }
        });
    },
    { deep: true, immediate: true },
);
</script>

<template>
    <div class="pointer-events-none fixed right-4 top-4 z-50 flex w-[calc(100%-2rem)] max-w-sm flex-col gap-3">
        <TransitionGroup
            enter-active-class="transition duration-200"
            enter-from-class="translate-y-2 opacity-0"
            enter-to-class="translate-y-0 opacity-100"
            leave-active-class="transition duration-150"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-for="toast in toasts"
                :key="toast.id"
                class="pointer-events-auto rounded-md border p-4 shadow-lg"
                :class="classes[toast.type] ?? classes.info"
                role="status"
            >
                <div class="flex gap-3">
                    <component :is="icons[toast.type] ?? icons.info" class="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
                    <div class="min-w-0 flex-1">
                        <p v-if="toast.title" class="text-sm font-semibold">{{ toast.title }}</p>
                        <p class="text-sm">{{ toast.message }}</p>
                    </div>
                    <IconButton label="Tutup notifikasi" variant="ghost" class="h-7 w-7 border-transparent" @click="remove(toast.id)">
                        <X class="h-4 w-4" aria-hidden="true" />
                    </IconButton>
                </div>
            </div>
        </TransitionGroup>
    </div>
</template>
