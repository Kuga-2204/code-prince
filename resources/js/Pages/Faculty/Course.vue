<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import FilterBar from '@/Components/FilterBar.vue';
import StatStrip from '@/Components/StatStrip.vue';
import StudentTable from '@/Components/StudentTable.vue';
import { useFilters } from '@/Composables/useFilters';

const props = defineProps({ course: Object, students: Object, summary: Object, top: Array, filters: Object, options: Object });

const { f, clear, query } = useFilters(() => route('faculty.course', props.course.id), props.filters, ['search', 'year', 'dept', 'section']);
const opt = (a) => a.map((v) => ({ value: v, label: v }));
const selects = computed(() => [
    { key: 'year', label: 'Year', options: opt(props.options.years) },
    { key: 'dept', label: 'Dept', options: opt(props.options.depts) },
    { key: 'section', label: 'Section', options: opt(props.options.sections) },
]);
const reportUrl = computed(() => route('faculty.report', { course: props.course.id, ...query() }));

const pct = (n, of) => (of ? Math.round((n / of) * 100) : 0);
const bars = computed(() => [['Easy', 'easy', 'bg-easy'], ['Medium', 'medium', 'bg-medium'], ['Hard', 'hard', 'bg-hard']].filter(([, k]) => props.summary.problems[k]).map(([label, k, color]) => {
    const possible = props.summary.problems[k] * props.summary.count;     // every student solving every problem
    return { label, color, problems: props.summary.problems[k], pct: Math.min(100, pct(props.summary[k], possible)) };
}));
const stats = computed(() => [
    { label: 'Students', value: props.summary.count },
    { label: 'Solved at least one', value: props.summary.active, note: `${pct(props.summary.active, props.summary.count)}%` },
    { label: 'Average solved', value: props.summary.avg },
]);
</script>

<template>
    <Head :title="course.code" />
    <AppLayout>
        <Link :href="route('faculty.home')" class="back-link"><Icon name="arrow-left" :size="15" /> My courses</Link>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="code-tag">{{ course.code }}</p>
                <h1 class="page-title mt-1">{{ course.name }}</h1>
            </div>
            <a :href="reportUrl" class="btn-primary"><Icon name="download" :size="17" /> Download report</a>
        </div>

        <StatStrip class="mt-8" :items="stats" />

        <div class="mt-12 grid gap-x-14 gap-y-10 lg:grid-cols-[1.4fr_1fr]">
            <section class="min-w-0">
                <h2 class="section-title">How much of the course is solved</h2>
                <p class="mt-0.5 text-sm text-muted">100% means every student in this view has solved every problem.</p>
                <p v-if="!bars.length" class="mt-4 text-muted">No problems are published in this course yet.</p>
                <div v-else v-inview class="mt-5 space-y-4">
                    <div v-for="b in bars" :key="b.label" class="grid grid-cols-[8.5rem_1fr_3rem] items-center gap-3">
                        <span><span class="font-medium">{{ b.label }}</span> <span class="text-sm text-faint">{{ b.problems }} {{ b.problems === 1 ? 'problem' : 'problems' }}</span></span>
                        <span class="h-3 rounded-[2px] bg-layer3"><span class="grow block h-full rounded-[2px]" :class="b.color" :style="{ width: b.pct + '%' }"></span></span>
                        <span class="text-right font-semibold tabular-nums">{{ b.pct }}%</span>
                    </div>
                </div>
            </section>
            <section class="min-w-0">
                <h2 class="section-title mb-3">Most solved</h2>
                <ol class="sheet">
                    <li v-for="t in top.slice(0, 3)" :key="t.id" class="ruled flex justify-between gap-3 px-3 py-2"><span class="truncate"><span class="mr-3 text-faint tabular-nums">{{ t.rank }}</span>{{ t.name }}</span><span class="font-semibold tabular-nums">{{ t.total }}</span></li>
                    <li v-if="!top.length" class="px-3 py-3 text-muted">No students in this view.</li>
                </ol>
            </section>
        </div>

        <h2 class="section-title mb-4 mt-14">Students</h2>
        <FilterBar :f="f" :selects="selects" @clear="clear" />
        <StudentTable :students="students" />
    </AppLayout>
</template>
