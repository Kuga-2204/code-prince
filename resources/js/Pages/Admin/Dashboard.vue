<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Icon from '@/Components/Icon.vue';
import Leaderboard from '@/Components/Leaderboard.vue';
import StatStrip from '@/Components/StatStrip.vue';
import { statusMeta, timeAgo } from '@/Composables/submission';

const props = defineProps({ stats: Object, recent: Array, leaders: Array, courseProgress: Array });

const figures = computed(() => [
    ['students', 'Students', 'admin.students.index'],
    ['faculty', 'Faculty', 'admin.faculty.index'],
    ['courses', 'Courses', 'admin.courses.index'],
    ['problems', 'Problems', 'admin.problems.index'],
    ['submissions', 'Submissions', null],
].map(([key, label, to]) => ({ label, value: props.stats[key].toLocaleString('en-IN'), href: to && route(to) })));
const detail = (r) => [r.reg_no, [r.dept, `${r.year ?? ''}${r.section ?? ''}`].filter(Boolean).join(' ')].filter(Boolean).join(', ');
</script>

<template>
    <Head title="Admin" />
    <AdminLayout title="Overview">
        <template #actions>
            <Link :href="route('admin.courses.index')" class="btn-secondary btn-sm !hidden sm:!inline-flex">Courses</Link>
            <Link :href="route('admin.problems.create')" class="btn-primary btn-sm"><Icon name="plus" :size="16" /> New problem</Link>
        </template>

        <StatStrip :items="figures" />
        <p v-if="stats.pending" class="mt-5 flex items-center gap-2 text-sm text-info">
            <Icon name="loader" :size="16" class="animate-spin" /> {{ stats.pending }} {{ stats.pending === 1 ? 'submission is' : 'submissions are' }} waiting to be judged
        </p>

        <div class="mt-12 grid gap-x-14 gap-y-12 xl:grid-cols-[1.3fr_1fr]">
            <div class="min-w-0 space-y-12">
                <section>
                    <h2 class="section-title mb-3">Course progress</h2>
                    <div class="sheet stack">
                        <table>
                            <thead><tr><th class="th">Course</th><th class="th text-right">Students</th><th class="th text-right">Active</th><th class="th text-right">Average solved</th></tr></thead>
                            <tbody>
                                <tr v-for="c in courseProgress" :key="c.id" class="ruled">
                                    <td class="td cell-main"><Link :href="route('admin.courses.show', c.id)" class="group"><span class="code-tag block">{{ c.code }}</span><span class="font-medium group-hover:text-brand">{{ c.name }}</span></Link></td>
                                    <td class="td text-right tabular-nums" data-l="Students">{{ c.students }}</td>
                                    <td class="td text-right tabular-nums" data-l="Active">{{ c.active }}</td>
                                    <td class="td whitespace-nowrap text-right tabular-nums" data-l="Average solved">{{ c.avg }} <span class="text-faint">of {{ c.problems }}</span></td>
                                </tr>
                                <tr v-if="!courseProgress.length"><td colspan="4" class="td py-8 text-muted">No courses yet.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section>
                    <h2 class="section-title mb-3">Latest submissions</h2>
                    <div class="sheet stack">
                        <table>
                            <thead><tr><th class="th">Student</th><th class="th">Problem</th><th class="th">Result</th><th class="th text-right">When</th></tr></thead>
                            <tbody>
                                <tr v-for="s in recent" :key="s.id" class="ruled">
                                    <td class="td cell-main whitespace-nowrap font-medium">{{ s.user?.name }}</td>
                                    <td class="td text-muted">{{ s.problem?.name }}</td>
                                    <td class="td text-sm" :class="statusMeta(s.status).cls">{{ statusMeta(s.status).label }}</td>
                                    <td class="td whitespace-nowrap text-right text-sm text-faint">{{ timeAgo(s.created_at) }}</td>
                                </tr>
                                <tr v-if="!recent.length"><td colspan="4" class="td py-8 text-muted">No submissions yet.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <section class="min-w-0">
                <div class="mb-3 flex items-baseline justify-between">
                    <h2 class="section-title">Leaderboard</h2>
                    <Link :href="route('admin.students.index')" class="link text-sm">All students</Link>
                </div>
                <Leaderboard :rows="leaders" :detail="detail" />
            </section>
        </div>
    </AdminLayout>
</template>
