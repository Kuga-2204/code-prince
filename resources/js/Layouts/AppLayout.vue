<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import Flash from '@/Components/Flash.vue';

defineProps({
    /** editor-style pages: fill the viewport, no page scroll, no container */
    full: Boolean,
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const initials = computed(() => (user.value?.name ?? '?').split(' ').map((p) => p[0]).slice(0, 2).join('').toUpperCase());

const links = computed(() => {
    const role = user.value.role;
    if (role === 'faculty') return [{ label: 'My courses', href: route('faculty.home'), active: 'faculty.*' }];
    if (role === 'admin') return [
        { label: 'Admin', href: route('admin.dashboard'), active: 'admin.*' },
        { label: 'Faculty view', href: route('faculty.home'), active: 'faculty.*' },
        { label: 'Problems', href: route('problems.index'), active: 'problems.*' },
    ];
    return [
        { label: 'Courses', href: route('dashboard'), active: ['dashboard', 'courses.*'] },
        { label: 'Problems', href: route('problems.index'), active: 'problems.*' },
        { label: 'Progress', href: route('progress'), active: 'progress' },
    ];
});
const isActive = (patterns) => [].concat(patterns).some((p) => route().current(p));
</script>

<template>
    <div :class="full ? 'flex h-dvh flex-col overflow-hidden' : 'min-h-screen'">
        <header class="on-chrome sticky top-0 z-40 shrink-0 bg-chrome text-white">
            <div class="flex flex-wrap items-center gap-x-8 px-4 sm:flex-nowrap sm:px-6" :class="!full && 'mx-auto max-w-6xl'">
                <Link :href="route('dashboard')" class="py-2.5"><ApplicationLogo /></Link>
                <nav class="order-last -mx-3 flex w-full self-stretch overflow-x-auto sm:order-none sm:mx-0 sm:w-auto" aria-label="Main">
                    <Link v-for="l in links" :key="l.label" :href="l.href" :aria-current="isActive(l.active) ? 'page' : undefined"
                        class="flex items-center whitespace-nowrap border-y-[3px] border-transparent px-3 py-1.5 text-base font-medium transition-colors"
                        :class="isActive(l.active) ? '!border-b-sun text-white' : 'text-white/75 hover:text-white'">
                        {{ l.label }}
                    </Link>
                </nav>

                <div class="ml-auto flex items-center gap-1">
                    <ThemeToggle />
                    <Dropdown align="right" width="64">
                        <template #trigger>
                            <button type="button" aria-label="Account menu" class="flex h-9 w-9 items-center justify-center overflow-hidden rounded-full bg-white text-xs font-semibold text-[#102a80]">
                                <img v-if="user.avatar_image" :src="user.avatar_image" class="h-full w-full object-cover" alt="" />
                                <span v-else>{{ initials }}</span>
                            </button>
                        </template>
                        <template #content>
                            <div class="mb-1 border-b border-line px-4 pb-3 pt-2">
                                <p class="truncate font-medium">{{ user.name }}</p>
                                <p class="truncate text-xs text-faint">{{ user.email }}</p>
                            </div>
                            <DropdownLink :href="route('profile.edit')">Profile and password</DropdownLink>
                            <Link :href="route('logout')" method="post" as="button"
                                class="block w-full px-4 py-2 text-start text-sm text-muted transition hover:bg-layer2 hover:text-fg">
                                Log out
                            </Link>
                        </template>
                    </Dropdown>
                </div>
            </div>
        </header>

        <main :class="full ? 'min-h-0 flex-1' : 'mx-auto max-w-6xl px-4 pb-20 pt-8 sm:px-6 sm:pt-10'">
            <slot />
        </main>
        <Flash />
        <ConfirmDialog />
    </div>
</template>
