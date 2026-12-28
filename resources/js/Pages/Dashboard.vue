<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import { LANGUAGES, isPending, statusMeta, timeAgo } from '@/Composables/submission';

const props = defineProps({ courses: Array, recent: Array });

const name = usePage().props.auth.user.name.split(' ')[0];
const sum = (key) => props.courses.reduce((a, c) => a + c[key], 0);
const totals = computed(() => ({ solved: sum('solved'), total: sum('total') }));

// The last thing they tried, if they have never solved it
const unfinished = computed(() => {
    const last = props.recent[0];
    return last && !last.solved && !isPending(last.status) ? last : null;
});
</script>

<template>
    <Head title="Courses" />
    <AppLayout>
        <h1 class="page-title">Hello, {{ name }}</h1>
        <p v-if="courses.length" class="mt-1 text-lg text-muted">You have solved {{ totals.solved }} of the {{ totals.total }} problems in your courses.</p>

        <div v-if="unfinished" class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded-xl bg-sun px-5 py-4 text-[#161a2e]">
            <p><span class="text-lg font-semibold">{{ unfinished.problem?.name }}</span><br>
                Your last attempt, {{ timeAgo(unfinished.created_at) }}: {{ statusMeta(unfinished.status).label.toLowerCase() }}.</p>
            <Link :href="route('problems.show', unfinished.problem_id)" class="btn bg-[#161a2e] text-white hover:bg-black">Try it again</Link>
        </div>

        <div class="mt-10 grid gap-x-14 gap-y-12 lg:grid-cols-[1.9fr_1fr]">
            <section class="min-w-0">
                <h2 class="section-title mb-3">Your courses</h2>
                <div class="sheet">
                    <Link v-for="c in courses" :key="c.id" :href="route('courses.show', c.id)"
                        class="group grid gap-x-8 gap-y-3 border-b border-line px-3 py-5 transition-colors hover:bg-layer2/60 sm:grid-cols-[1fr_11rem]">
                        <div>
                            <p class="code-tag">{{ c.code }}</p>
                            <h3 class="mt-0.5 text-xl font-semibold leading-snug group-hover:text-brand">{{ c.name }}</h3>
                            <p v-if="c.description" class="mt-1 line-clamp-2 text-muted">{{ c.description }}</p>
                        </div>
                        <div class="sm:pt-6">
                            <p class="mb-2 text-sm text-muted"><span class="text-lg font-semibold text-fg tabular-nums">{{ c.solved }}</span> of {{ c.total }} solved</p>
                            <ProgressBar :value="c.solved" :max="c.total" />
                        </div>
                    </Link>
                    <EmptyState v-if="!courses.length" title="You are not enrolled in a course yet"
                        text="Courses show up here once the college enrols you. If you expected to see one, ask your faculty." />
                </div>
            </section>

            <section class="min-w-0">
                <h2 class="section-title mb-3">Recent submissions</h2>
                <div class="sheet">
                    <Link v-for="s in recent" :key="s.id" :href="route('problems.show', s.problem_id)"
                        class="block border-b border-line px-3 py-2.5 transition-colors hover:bg-layer2/60">
                        <span class="flex items-baseline justify-between gap-3">
                            <span class="truncate font-medium">{{ s.problem?.name }}</span>
                            <span class="shrink-0 text-xs text-faint">{{ timeAgo(s.created_at) }}</span>
                        </span>
                        <span class="flex justify-between gap-3 text-sm"><span :class="statusMeta(s.status).cls">{{ statusMeta(s.status).label }}</span><span class="text-xs text-faint">{{ LANGUAGES[s.language_id] }}</span></span>
                    </Link>
                    <EmptyState v-if="!recent.length" title="Nothing submitted yet" text="Your submissions are listed here with their results." />
                </div>
            </section>
        </div>
    </AppLayout>
</template>
