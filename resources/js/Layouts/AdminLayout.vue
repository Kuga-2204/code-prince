<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import { useMarker } from '@/Composables/motion';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import BottomNav from '@/Components/BottomNav.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import Flash from '@/Components/Flash.vue';

defineProps({ title: String, subtitle: String });

const user = computed(() => usePage().props.auth.user);
const nav = [
    { label: 'Overview', icon: 'home', href: route('admin.dashboard'), active: 'admin.dashboard' },
    { label: 'Students', icon: 'users', href: route('admin.students.index'), active: 'admin.students.*' },
    { label: 'Faculty', icon: 'shield', href: route('admin.faculty.index'), active: 'admin.faculty.*' },
    { label: 'Courses', icon: 'book', href: route('admin.courses.index'), active: 'admin.courses.*' },
    { label: 'Problems', icon: 'code', href: route('admin.problems.index'), active: 'admin.problems.*' },
];
const side = useMarker('admin', 'y');
const isActive = (p) => route().current(p);
</script>

<template>
    <div class="min-h-screen md:flex">
        <!-- a sidebar from md up; on phones a slim top bar, with the menu along the bottom edge -->
        <aside class="on-chrome flex shrink-0 flex-col bg-chrome text-white md:sticky md:top-0 md:h-screen md:w-56">
            <div class="flex items-center justify-between px-4 py-2 md:px-5 md:pb-6 md:pt-5">
                <Link :href="route('admin.dashboard')"><ApplicationLogo /></Link>
                <div class="flex items-center md:hidden">
                    <ThemeToggle />
                    <Link :href="route('logout')" method="post" as="button" class="min-h-11 pl-3 text-sm font-medium text-white/85">Log out</Link>
                </div>
            </div>
            <nav ref="side" class="relative hidden md:block md:flex-1" aria-label="Admin">
                <span data-marker class="pointer-events-none absolute inset-x-0 border-l-[3px] border-sun bg-chrome-deep" aria-hidden="true"></span>
                <Link v-for="n in nav" :key="n.label" :href="n.href" :aria-current="isActive(n.active) ? 'page' : undefined"
                    class="relative block px-5 py-2 text-base font-medium transition-colors"
                    :class="isActive(n.active) ? 'text-white' : 'text-white/75 hover:text-white'">
                    {{ n.label }}
                </Link>
            </nav>
            <div class="hidden border-t border-white/15 px-5 py-4 text-sm md:block">
                <div class="flex items-center justify-between gap-2">
                    <Link :href="route('profile.edit')" class="truncate font-medium hover:underline">{{ user.name }}</Link>
                    <ThemeToggle class="-mr-2.5" />
                </div>
                <Link :href="route('problems.index')" class="block py-1 text-white/75 hover:text-white">Open the problem set</Link>
                <Link :href="route('logout')" method="post" as="button" class="py-1 text-white/75 hover:text-white">Log out</Link>
            </div>
        </aside>

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-30 border-b border-line bg-app">
                <div class="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-x-4 px-4 py-2 sm:min-h-[4.5rem] sm:py-3 sm:px-8">
                    <div class="min-w-0">
                        <h1 class="truncate text-2xl font-semibold leading-tight">{{ title }}</h1>
                        <p v-if="subtitle" class="truncate text-sm text-muted">{{ subtitle }}</p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2"><slot name="actions" /></div>
                </div>
            </header>
            <main class="enter mx-auto max-w-6xl px-4 pb-28 pt-6 sm:px-8 md:pb-20 md:pt-8"><slot /></main>
        </div>
        <BottomNav :links="nav.map((n) => ({ ...n, current: isActive(n.active) }))" class="md:hidden" />
        <Flash />
        <ConfirmDialog />
    </div>
</template>
