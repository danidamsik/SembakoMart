import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function useAppSettings() {
    const page = usePage();
    const settings = computed(() => page.props.appSettings ?? {});

    return {
        settings,
    };
}
