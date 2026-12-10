<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import ThemeToggle from '@/Components/ThemeToggle.vue';
import Icon from '@/Components/Icon.vue';

const user = usePage().props.auth.user;

const features = [
    ['book', 'Course-based problem sets', 'Instructors publish problems per course and topic. You only see what you are enrolled in.'],
    ['terminal', 'A real coding workspace', 'Write code in a full editor, run it on sample tests and submit against the hidden suite.'],
    ['flask', 'Instant, fair judging', 'Every submission is queued and executed in an isolated sandbox with time and memory limits.'],
    ['history', 'Track your progress', 'See solved problems, attempts and your full submission history for every problem.'],
];
</script>

<template>
    <Head title="Welcome" />
    <div class="min-h-screen">
        <header class="mx-auto flex h-16 max-w-6xl items-center justify-between px-6">
            <ApplicationLogo />
            <div class="flex items-center gap-2">
                <ThemeToggle />
                <template v-if="user">
                    <Link :href="route('dashboard')" class="btn-primary">Open dashboard</Link>
                </template>
                <template v-else>
                    <Link :href="route('login')" class="btn-primary">Log in</Link>
                </template>
            </div>
        </header>

        <section class="relative mx-auto max-w-6xl px-6 pb-20 pt-16 text-center sm:pt-24">
            <div class="pointer-events-none absolute left-1/2 top-0 h-72 w-[40rem] -translate-x-1/2 rounded-full bg-brand/10 blur-3xl"></div>
            <span class="chip relative mb-5 gap-1.5"><Icon name="shield" :size="13" class="text-brand" /> Built for university courses</span>
            <h1 class="relative mx-auto max-w-3xl text-4xl font-bold tracking-tight sm:text-6xl">
                Practice code. <span class="text-brand">Pass your course.</span>
            </h1>
            <p class="relative mx-auto mt-5 max-w-xl text-base text-muted sm:text-lg">
                A coding practice platform where your instructors set the problems and the judge tells you instantly whether your solution works.
            </p>
            <div class="relative mt-8 flex justify-center gap-3">
                <Link :href="user ? route('dashboard') : route('login')" class="btn-primary !px-6 !py-2.5 text-base">{{ user ? 'Open dashboard' : 'Log in' }}</Link>
            </div>

            <div class="relative mx-auto mt-16 max-w-3xl overflow-hidden rounded-xl border border-line bg-layer1 text-left shadow-pop">
                <div class="flex items-center gap-1.5 border-b border-line px-4 py-2.5">
                    <span class="h-2.5 w-2.5 rounded-full bg-hard/70"></span><span class="h-2.5 w-2.5 rounded-full bg-medium/70"></span><span class="h-2.5 w-2.5 rounded-full bg-ok/70"></span>
                    <span class="ml-3 text-xs text-faint">Sum of Numbers — Python 3</span>
                </div>
                <pre class="overflow-x-auto p-5 font-mono text-[13px] leading-6"><span class="text-faint">1</span>  n = int(input())
<span class="text-faint">2</span>  nums = list(map(int, input().split()))
<span class="text-faint">3</span>  print(sum(nums))</pre>
                <div class="flex items-center gap-2 border-t border-line bg-ok/5 px-5 py-3 text-sm text-ok">
                    <Icon name="check" :size="16" stroke="2.5" /> <span class="font-medium">Accepted</span>
                    <span class="text-faint">· 5 / 5 test cases passed</span>
                </div>
            </div>
        </section>

        <section class="mx-auto grid max-w-6xl gap-4 px-6 pb-24 sm:grid-cols-2 lg:grid-cols-4">
            <div v-for="[icon, title, text] in features" :key="title" class="card p-5">
                <span class="mb-3 flex h-10 w-10 items-center justify-center rounded-lg bg-brand/10 text-brand"><Icon :name="icon" /></span>
                <h3 class="font-semibold">{{ title }}</h3>
                <p class="mt-1.5 text-muted">{{ text }}</p>
            </div>
        </section>
    </div>
</template>
