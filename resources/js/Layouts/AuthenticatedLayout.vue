<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    Boxes,
    ChevronDown,
    ClipboardList,
    FileText,
    Home,
    LogOut,
    Menu,
    Package,
    Receipt,
    Settings,
    ShoppingCart,
    Tags,
    Users,
    Wallet,
    Warehouse,
    X,
} from 'lucide-vue-next';
import Badge from '@/Components/Badge.vue';
import Breadcrumbs from '@/Components/Breadcrumbs.vue';
import IconButton from '@/Components/IconButton.vue';
import ToastHost from '@/Components/ToastHost.vue';

defineProps({
    title: {
        type: String,
        default: 'Dashboard',
    },
    breadcrumbs: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const mobileOpen = ref(false);
const userMenuOpen = ref(false);

const user = computed(() => page.props.auth.user);

const roleLabels = {
    super_admin: 'Super Admin',
    cashier: 'Admin / Kasir',
    employee: 'Karyawan',
};

const roleBadge = {
    super_admin: 'super-admin',
    cashier: 'cashier',
    employee: 'employee',
};

const menus = {
    super_admin: [
        { label: 'Dashboard', href: '/dashboard', icon: Home },
        { label: 'Manajemen Pengguna', href: '/users', icon: Users },
        { label: 'Produk', href: '/products', icon: Package },
        { label: 'Kategori', href: '/categories', icon: Tags },
        { label: 'Satuan', href: '/units', icon: Boxes },
        { label: 'Supplier', href: '/suppliers', icon: Warehouse },
        { label: 'Customer', href: '/customers', icon: Users },
        { label: 'Pembelian', href: '/purchases', icon: ClipboardList },
        { label: 'Penjualan', href: '/sales', icon: ShoppingCart },
        { label: 'Stok', href: '/stock', icon: Boxes },
        { label: 'Riwayat Stok', href: '/stock/movements', icon: ClipboardList },
        { label: 'Pengeluaran', href: '/expenses', icon: Wallet },
        { label: 'Laporan', href: '/reports', icon: BarChart3 },
        { label: 'Settings', href: '/settings', icon: Settings },
    ],
    cashier: [
        { label: 'Dashboard', href: '/dashboard', icon: Home },
        { label: 'Kasir / Penjualan', href: '/pos', icon: ShoppingCart },
        { label: 'Riwayat Penjualan', href: '/sales', icon: Receipt },
        { label: 'Produk', href: '/products', icon: Package },
        { label: 'Stok', href: '/stock', icon: Boxes },
        { label: 'Customer', href: '/customers', icon: Users },
        { label: 'Draft Pembelian', href: '/purchases/drafts', icon: ClipboardList },
        { label: 'Cetak Nota', href: '/receipts', icon: FileText },
    ],
    employee: [
        { label: 'Dashboard', href: '/dashboard', icon: Home },
        { label: 'Produk', href: '/products', icon: Package },
        { label: 'Stok', href: '/stock', icon: Boxes },
        { label: 'Stok Menipis', href: '/stock/low', icon: Boxes },
        { label: 'Draft Pembelian', href: '/purchases/drafts', icon: ClipboardList },
    ],
};

const navigation = computed(() => menus[user.value?.role] ?? []);

const isActive = (href) => {
    const current = page.url.split('?')[0];

    if (href === '/dashboard') {
        return current === href;
    }

    if (href === '/stock') {
        return current === '/stock' || current === '/stock/adjustments/create';
    }

    if (href === '/receipts') {
        return current === '/receipts' || current.endsWith('/receipt');
    }

    return current === href || current.startsWith(`${href}/`);
};

const logout = () => {
    router.post(route('logout'));
};
</script>

<template>
    <div class="min-h-screen bg-slate-50">
        <ToastHost />

        <div v-if="mobileOpen" class="fixed inset-0 z-40 lg:hidden">
            <div class="absolute inset-0 bg-slate-900/50" @click="mobileOpen = false" />
            <aside class="absolute inset-y-0 left-0 flex w-72 flex-col bg-white shadow-xl">
                <div class="flex h-16 items-center justify-between border-b border-slate-200 px-4">
                    <Link href="/dashboard" class="font-bold text-primary-800">SembakoMart</Link>
                    <IconButton label="Tutup menu" variant="ghost" @click="mobileOpen = false">
                        <X class="h-5 w-5" aria-hidden="true" />
                    </IconButton>
                </div>
                <nav class="flex-1 space-y-1 overflow-y-auto p-3">
                    <Link
                        v-for="item in navigation"
                        :key="item.href"
                        :href="item.href"
                        class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-semibold transition"
                        :class="isActive(item.href) ? 'bg-primary-50 text-primary-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                        @click="mobileOpen = false"
                    >
                        <component :is="item.icon" class="h-5 w-5" aria-hidden="true" />
                        {{ item.label }}
                    </Link>
                </nav>
            </aside>
        </div>

        <aside class="fixed inset-y-0 left-0 hidden w-72 border-r border-slate-200 bg-white lg:flex lg:flex-col">
            <div class="flex h-16 items-center border-b border-slate-200 px-5">
                <Link href="/dashboard" class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-md bg-primary-700 text-sm font-bold text-white">SM</span>
                    <span>
                        <span class="block text-base font-bold text-slate-900">SembakoMart</span>
                        <span class="block text-xs font-medium text-slate-500">Management System</span>
                    </span>
                </Link>
            </div>
            <nav class="flex-1 space-y-1 overflow-y-auto p-4">
                <Link
                    v-for="item in navigation"
                    :key="item.href"
                    :href="item.href"
                    class="flex items-center gap-3 rounded-md px-3 py-2 text-sm font-semibold transition"
                    :class="isActive(item.href) ? 'bg-primary-50 text-primary-800' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900'"
                >
                    <component :is="item.icon" class="h-5 w-5" aria-hidden="true" />
                    {{ item.label }}
                </Link>
            </nav>
        </aside>

        <div class="lg:pl-72">
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
                <div class="flex h-16 items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <IconButton label="Buka menu" variant="ghost" class="lg:hidden" @click="mobileOpen = true">
                            <Menu class="h-5 w-5" aria-hidden="true" />
                        </IconButton>
                        <div>
                            <p class="text-sm font-semibold text-slate-900">{{ title }}</p>
                            <p class="hidden text-xs text-slate-500 sm:block">Asia/Makassar</p>
                        </div>
                    </div>

                    <div class="relative">
                        <button
                            type="button"
                            class="flex items-center gap-3 rounded-md px-2 py-1.5 text-left transition hover:bg-slate-100 focus-ring"
                            @click="userMenuOpen = !userMenuOpen"
                        >
                            <span class="hidden sm:block">
                                <span class="block text-sm font-semibold text-slate-900">{{ user.name }}</span>
                                <span class="block text-xs text-slate-500">{{ user.email }}</span>
                            </span>
                            <Badge :variant="roleBadge[user.role]">{{ roleLabels[user.role] }}</Badge>
                            <ChevronDown class="h-4 w-4 text-slate-500" aria-hidden="true" />
                        </button>
                        <div
                            v-if="userMenuOpen"
                            class="absolute right-0 mt-2 w-48 rounded-md border border-slate-200 bg-white py-1 shadow-lg"
                        >
                            <Link href="/profile" class="block px-4 py-2 text-sm text-slate-700 hover:bg-slate-50">Profile</Link>
                            <button
                                type="button"
                                class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm text-red-700 hover:bg-red-50"
                                @click="logout"
                            >
                                <LogOut class="h-4 w-4" aria-hidden="true" />
                                Logout
                            </button>
                        </div>
                    </div>
                </div>
            </header>

            <main class="min-w-0 overflow-hidden px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl">
                    <Breadcrumbs :items="breadcrumbs" />
                    <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h1 class="text-2xl font-bold text-slate-900">{{ title }}</h1>
                            <p v-if="$slots.description" class="mt-1 text-sm text-slate-500">
                                <slot name="description" />
                            </p>
                        </div>
                        <div v-if="$slots.actions" class="flex flex-wrap gap-2">
                            <slot name="actions" />
                        </div>
                    </div>

                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
