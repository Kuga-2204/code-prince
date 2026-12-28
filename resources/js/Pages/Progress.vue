<script setup>
import { computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import Heatmap from '@/Components/Heatmap.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import Leaderboard from '@/Components/Leaderboard.vue';
import StatStrip from '@/Components/StatStrip.vue';

const props = defineProps({ overall: Object, courses: Array, heatmap: Object, board: Object, courseOptions: Array });

const rows = computed(() => {
    const top = props.board?.top ?? [];
    const me = props.board?.me;
    return me && !top.some((t) => t.id === me.id) ? [...top, { gap: true }, me] : top;
});
const pick = (e) => router.get(route('progress'), { course: e.target.value }, { preserveScroll: true, preserveState: true });
const diff = [['easy', 'Easy', 'text-easy'], ['medium', 'Medium', 'text-medium'], ['hard', 'Hard', 'text-hard']];
const stats = computed(() => [
    { label: 'Problems solved', value: props.overall.total },
    ...diff.map(([k, label, cls]) => ({ label, value: props.overall[k], cls })),
]);
const detail = (r) => [r.dept, r.section && `Section ${r.section}`].filter(Boolean).join(', ');
</script>

<template>
    <Head title="Progress" />
    <AppLayout>
        <h1 class="page-title">Your progress</h1>
        <StatStrip class="mt-6" :items="stats" />

        <section class="mt-12">
            <h2 class="section-title mb-1">Activity</h2>
            <Heatmap :data="heatmap" />
        </section>

        <div class="mt-12 grid gap-x-14 gap-y-12 lg:grid-cols-[1fr_1.25fr]">
            <section class="min-w-0">
                <h2 class="section-title mb-3 flex min-h-10 items-center">By course</h2>
                <div class="sheet">
                    <div v-for="c in courses" :key="c.id" class="border-b border-line px-3 py-4">
                        <div class="flex items-start justify-between gap-4">
                            <div><p class="code-tag">{{ c.code }}</p><p class="font-semibold leading-snug">{{ c.name }}</p></div>
                            <p class="whitespace-nowrap text-sm text-muted"><span class="text-lg font-semibold text-fg">{{ c.solved.total }}</span> of {{ c.totals.total }}</p>
                        </div>
                        <ProgressBar class="mt-3" :value="c.solved.total" :max="c.totals.total" />
                        <p class="mt-3 flex flex-wrap gap-x-5 text-sm text-muted">
                            <template v-for="[k, label, cls] in diff" :key="k"><span v-if="c.totals[k]"><span class="font-medium" :class="cls">{{ label }}</span> {{ c.solved[k] }} of {{ c.totals[k] }}</span></template>
                        </p>
                    </div>
                    <EmptyState v-if="!courses.length" title="No courses yet" text="Your progress in each course is shown here once you are enrolled." />
                </div>
            </section>

            <section v-if="board" class="min-w-0">
                <div class="mb-3 flex min-h-10 items-center justify-between gap-4">
                    <h2 class="section-title">{{ board.rank ? `You are ranked ${board.rank} of ${board.size}` : 'Leaderboard' }}</h2>
                    <select class="input !w-auto" aria-label="Course" :value="board.course.id" @change="pick">
                        <option v-for="c in courseOptions" :key="c.id" :value="c.id">{{ c.code }}</option>
                    </select>
                </div>
                <Leaderboard :rows="rows" :me-id="board.me?.id" :detail="detail" />
            </section>
        </div>
    </AppLayout>
</template>
