<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import CampusScene from '@/Components/CampusScene.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';

const user = usePage().props.auth.user;

const roles = [
    ['Students', [
        'See only the courses you are enrolled in, with problems grouped by topic.',
        'Run against the sample cases or your own input before you submit.',
        'Reopen any past submission and load it back into the editor.',
        'Check your rank in each course and your activity over the year.',
    ]],
    ['Faculty', [
        'Open a course to see how many of your students have started, and who is ahead.',
        'Filter by year, department and section.',
        'Download solved counts for the class as a CSV report.',
    ]],
    ['Administrators', [
        'Register students and faculty from an Excel sheet. Logins are emailed to them.',
        'Write problems with examples, hints and starter code for each language.',
        'Upload hidden test cases from a CSV file.',
    ]],
];
</script>

<template>
    <Head title="Programming practice" />
    <div>
        <div class="on-chrome relative flex flex-col overflow-hidden bg-gradient-to-b from-[#102a80] to-[#2a55c4] text-white">
            <header class="mx-auto flex w-full max-w-6xl items-center justify-between px-5 pt-5 sm:px-6">
                <ApplicationLogo />
                <div class="flex items-center gap-2">
                    <ThemeToggle />
                    <Link :href="user ? route('dashboard') : route('login')" class="btn border border-white/40 text-white hover:border-white">{{ user ? 'Open my courses' : 'Log in' }}</Link>
                </div>
            </header>

            <section class="mx-auto w-full max-w-6xl px-5 pb-10 pt-14 sm:px-6 sm:pt-20">
                <h1 class="max-w-[24ch] text-[2.75rem] font-semibold leading-[1.02] tracking-[-0.02em] sm:text-6xl lg:text-[5rem]">The programming lab that stays open after class</h1>
                <p class="mt-5 max-w-[34rem] text-lg leading-relaxed text-white/85">
                    Solve the problems your faculty set, in Python, Java, C++, C or JavaScript. Each submission runs against hidden test cases, and you see the result as soon as it is judged.
                </p>
                <Link :href="user ? route('dashboard') : route('login')" class="btn-sun mt-8 !min-h-12 !px-6 !text-base">{{ user ? 'Open my courses' : 'Log in with your college account' }}</Link>
            </section>
            <CampusScene class="h-56 sm:h-[22rem]" />
        </div>

        <section class="mx-auto max-w-6xl px-5 py-16 sm:px-6 sm:py-24">
            <h2 class="max-w-[24ch] text-3xl font-semibold leading-tight sm:text-4xl">Read the problem, write the program, find out if it works</h2>
            <div class="mt-10 grid overflow-hidden rounded-xl border border-line lg:grid-cols-[1fr_1.25fr]">
                <div class="border-b border-line p-6 lg:border-b-0 lg:border-r">
                    <p class="text-xl font-semibold">Sum of Numbers</p>
                    <p class="mt-1 text-sm font-medium text-easy">Easy</p>
                    <p class="mt-4">You are given an integer <code class="rounded-md bg-layer2 px-1.5 py-0.5 font-mono text-[13px]">n</code> followed by <code class="rounded-md bg-layer2 px-1.5 py-0.5 font-mono text-[13px]">n</code> integers. Print their sum.</p>
                    <div class="mt-5 grid grid-cols-2 gap-3">
                        <div><p class="mb-1 text-xs text-muted">Input</p><pre class="io min-h-[4.5rem]">3
1 2 3</pre></div>
                        <div><p class="mb-1 text-xs text-muted">Output</p><pre class="io min-h-[4.5rem]">6</pre></div>
                    </div>
                </div>
                <div class="flex min-w-0 flex-col">
                    <p class="border-b border-line px-5 py-2.5 text-sm text-muted">Python 3</p>
                    <pre class="flex-1 overflow-x-auto px-5 py-5 font-mono text-sm leading-7"><span class="mr-5 select-none text-faint">1</span>n = <span class="text-hard">int</span>(<span class="text-hard">input</span>())
<span class="mr-5 select-none text-faint">2</span>nums = <span class="text-hard">list</span>(<span class="text-hard">map</span>(<span class="text-hard">int</span>, <span class="text-hard">input</span>().split()))
<span class="mr-5 select-none text-faint">3</span><span class="text-hard">print</span>(<span class="text-hard">sum</span>(nums))</pre>
                    <div class="border-t border-line px-5 py-4">
                        <p class="flex flex-wrap items-baseline gap-x-3"><span class="text-xl font-semibold text-ok">Accepted</span><span class="text-sm text-muted">5 of 5 test cases passed</span></p>
                        <ProgressBar class="mt-3 max-w-xs" :value="5" :max="5" color="bg-ok" />
                    </div>
                </div>
            </div>
        </section>

        <section class="mx-auto grid max-w-6xl gap-x-12 gap-y-12 px-5 pb-20 sm:px-6 sm:pb-28 md:grid-cols-3">
            <div v-for="[name, items] in roles" :key="name">
                <h2 class="border-b-2 border-rule pb-2 text-2xl font-semibold">{{ name }}</h2>
                <ul><li v-for="t in items" :key="t" class="border-b border-line py-3 text-muted">{{ t }}</li></ul>
            </div>
        </section>

        <footer class="bg-[#102a80] text-white">
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-6 px-5 py-10 sm:px-6">
                <img src="/images/crest.png" alt="College crest" class="h-20 w-auto" />
                <div class="max-w-xl">
                    <p class="text-lg font-semibold leading-snug">New Prince Shri Bhavani College of Engineering &amp; Technology</p>
                    <p class="mt-1 text-white/80">Accounts are created by the college. Your login details are sent to your email address.</p>
                </div>
            </div>
        </footer>
    </div>
</template>
