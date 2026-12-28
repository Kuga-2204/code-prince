<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

// Phone navigation. links: [{ label, icon, href, current }]
defineProps({ links: Array });
</script>

<template>
    <nav class="on-chrome fixed inset-x-0 bottom-0 z-40 flex bg-chrome pb-[env(safe-area-inset-bottom)] text-white" aria-label="Main">
        <Link v-for="l in links" :key="l.label" :href="l.href" :aria-current="l.current ? 'page' : undefined"
            class="flex min-h-14 min-w-0 flex-1 flex-col items-center justify-center gap-0.5 border-t-[3px] text-[13px] font-medium leading-tight"
            :class="l.current ? 'border-sun text-white' : 'border-transparent text-white/75'">
            <Icon :name="l.icon" :size="20" /> {{ l.label }}
        </Link>
    </nav>
</template>
