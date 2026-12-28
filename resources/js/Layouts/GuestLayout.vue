<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import CampusScene from '@/Components/CampusScene.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
</script>

<template>
    <div class="flex min-h-screen flex-col lg:grid lg:grid-cols-[1.15fr_1fr]">
        <aside class="on-chrome relative flex flex-col overflow-hidden bg-gradient-to-b from-[#102a80] to-[#2a55c4] text-white">
            <div class="px-5 pt-5 sm:px-10 lg:pt-10">
                <Link href="/" class="inline-block"><ApplicationLogo /></Link>
                <p class="mt-10 hidden max-w-sm text-2xl font-medium leading-snug lg:block">New Prince Shri Bhavani College of Engineering &amp; Technology</p>
            </div>
            <CampusScene class="mt-auto h-28 sm:h-40 lg:h-[56vh]" />
        </aside>

        <section class="relative flex flex-1 items-start justify-center px-5 pb-[calc(2.5rem+env(safe-area-inset-bottom))] pt-8 sm:px-10 lg:items-center">
            <div class="absolute right-3 top-3"><ThemeToggle /></div>
            <div class="enter w-full max-w-sm"><slot /></div>
        </section>
    </div>
</template>
