<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import CampusScene from '@/Components/CampusScene.vue';
import Heatmap from '@/Components/Heatmap.vue';
import SubmissionDemo from '@/Components/SubmissionDemo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const user = usePage().props.auth.user;

// An example year for the activity chart: quiet holidays, busy weeks before exams
const year = Object.fromEntries(Array.from({ length: 365 }, (_, i) => {
    const d = new Date(); d.setDate(d.getDate() - i);
    const wave = Math.sin(i / 21) + Math.sin(i / 7.3) * 0.7;
    const n = Math.max(0, Math.round(wave * 2.4 + ((i * 7919) % 13) / 3 - 1.6));
    return [`${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`, { total: n, accepted: Math.ceil(n * 0.6) }];
}).filter(([, c]) => c.total));
</script>

<template>
    <Head title="Programming practice" />
    <div>
        <div class="sky hero relative flex flex-col overflow-hidden">
            <header class="mx-auto flex w-full max-w-6xl items-center justify-between px-5 pt-5 sm:px-6">
                <ApplicationLogo />
                <ThemeToggle class="-mr-2.5" />
            </header>

            <section class="hero-copy enter relative z-10 mx-auto w-full max-w-6xl px-5 text-center sm:px-6">
                <h1>The lab is always open</h1>
                <p>Solve your course problems and see your results straight away.</p>
                <Link :href="user ? route('dashboard') : route('login')" class="btn-primary dark:bg-sun dark:text-[#161a2e] dark:hover:bg-sun dark:hover:brightness-95 cta">{{ user ? 'Open my courses' : 'Log in to start' }}</Link>
            </section>
            <CampusScene class="scene" />
        </div>

        <section class="on-chrome overflow-hidden bg-[#102a80] text-white dark:bg-[#071649]">
            <div class="mx-auto max-w-6xl px-4 pb-20 pt-14 sm:px-6 sm:pb-28 sm:pt-20">
                <div v-inview class="enter">
                    <h2 class="max-w-[20ch] text-4xl font-semibold leading-[1.05] tracking-[-0.015em] sm:text-5xl">Read the problem, write the program, find out if it works</h2>
                </div>
                <SubmissionDemo class="mt-10 sm:mt-14" />
            </div>
        </section>

        <section class="mx-auto max-w-6xl px-4 py-20 sm:px-6 sm:py-28">
            <div v-inview class="enter">
                <h2 class="max-w-[20ch] text-4xl font-semibold leading-[1.05] tracking-[-0.015em] sm:text-5xl">Every day you practise shows up here</h2>
                <p class="mt-4 text-lg text-muted">Your own chart fills in as you submit. This one is an example.</p>
            </div>
            <Heatmap class="mt-10" :data="year" />
        </section>

        <footer class="bg-[#102a80] text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-6 px-5 py-14 sm:px-6">
                <img src="/images/crest.png" alt="College crest" class="h-20 w-auto" />
                <div class="max-w-xl">
                    <p class="text-lg font-semibold leading-snug">New Prince Shri Bhavani College of Engineering &amp; Technology</p>
                    <p class="mt-1 text-white/80">Accounts are created by the college. Your login details are sent to your email address.</p>
                </div>
                <Link :href="user ? route('dashboard') : route('login')" class="btn-sun !min-h-12 !px-6 !text-base sm:ml-auto">{{ user ? 'Open my courses' : 'Log in' }}</Link>
            </div>
        </footer>
    </div>
</template>

<style scoped>
.hero { height: max(100svh, 34rem); }
.hero-copy { padding-top: clamp(1.25rem, 5svh, 4rem); padding-bottom: clamp(1.25rem, 4svh, 3rem); }
.hero-copy h1 { font-weight: 600; font-size: clamp(2.6rem, 5.2vw, 4.75rem); line-height: 1.04; letter-spacing: -0.02em; }
.hero-copy p { margin: 0.7rem auto 0; max-width: 40rem; text-wrap: balance; font-size: 1.125rem; line-height: 1.5; opacity: 0.85; }
.cta { margin-top: 1.4rem; min-height: 3rem; padding-inline: 1.75rem; font-size: 1rem; }
.scene { flex: 1 1 0; min-height: 0; }
@media (max-width: 639px) {
    .hero { height: min(max(100svh, 34rem), 46rem); }
    .scene { width: 200%; margin-left: -50%; }      /* closer in, so the building is not a thin strip */
}

/* Scrolling away: the words lift off faster than the building, which settles behind them */
@supports (animation-timeline: scroll()) {
    @media (prefers-reduced-motion: no-preference) {
        .hero-copy { animation: lift linear both; animation-timeline: scroll(); animation-range: 0 34rem; }
        .scene { animation: settle linear both; animation-timeline: scroll(); animation-range: 0 50rem; transform-origin: 50% 100%; }
        @keyframes lift { to { opacity: 0.15; transform: translateY(-3rem); } }
        @keyframes settle { to { transform: scale(1.09); } }
    }
}
</style>
