<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import Flash from '@/Components/Flash.vue';

defineProps({ title: String, subtitle: String });

const user = computed(() => usePage().props.auth.user);
const nav = [
    { label: 'Overview', href: route('admin.dashboard'), active: 'admin.dashboard' },
    { label: 'Students', href: route('admin.students.index'), active: 'admin.students.*' },
    { label: 'Faculty', href: route('admin.faculty.index'), active: 'admin.faculty.*' },
    { label: 'Courses', href: route('admin.courses.index'), active: 'admin.courses.*' },
    { label: 'Problems', href: route('admin.problems.index'), active: 'admin.problems.*' },
];
const isActive = (p) => route().current(p);
</script>

<template>
    <div class="min-h-screen md:flex">
        <!-- a sidebar from md up, a top bar with a scrolling menu on phones -->
        <aside class="on-chrome flex shrink-0 flex-col bg-chrome text-white md:sticky md:top-0 md:h-screen md:w-56">
            <div class="flex items-center justify-between px-4 pt-2 md:px-5 md:pb-6 md:pt-5">
                <Link :href="route('admin.dashboard')"><ApplicationLogo /></Link>
                <ThemeToggle class="md:hidden" />
            </div>
            <nav class="flex overflow-x-auto px-1 md:block md:flex-1 md:px-0" aria-label="Admin">
                <Link v-for="n in nav" :key="n.label" :href="n.href" :aria-current="isActive(n.active) ? 'page' : undefined"
                    class="block whitespace-nowrap border-b-[3px] border-transparent px-3 py-2 text-base font-medium transition-colors md:border-b-0 md:border-l-[3px] md:px-[1.05rem]"
                    :class="isActive(n.active) ? '!border-sun text-white md:bg-chrome-deep' : 'text-white/75 hover:text-white'">
                    {{ n.label }}
                </Link>
                <Link :href="route('logout')" method="post" as="button" class="whitespace-nowrap px-3 py-2 text-base font-medium text-white/75 md:hidden">Log out</Link>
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
                <div class="mx-auto flex min-h-[4.5rem] max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 sm:px-8">
                    <div class="min-w-0">
                        <h1 class="truncate text-2xl font-semibold leading-tight">{{ title }}</h1>
                        <p v-if="subtitle" class="truncate text-sm text-muted">{{ subtitle }}</p>
                    </div>
                    <div class="flex items-center gap-2"><slot name="actions" /></div>
                </div>
            </header>
            <main class="mx-auto max-w-6xl px-4 pb-20 pt-8 sm:px-8"><slot /></main>
        </div>
        <Flash />
        <ConfirmDialog />
    </div>
</template>
