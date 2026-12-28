<script setup>
import { computed, reactive, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import StatusIcon from '@/Components/StatusIcon.vue';
import DifficultyBadge from '@/Components/DifficultyBadge.vue';
import Pagination from '@/Components/Pagination.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({ problems: Object, courses: Array, difficulties: Array, filters: Object });

const f = reactive({
    search: props.filters.search ?? '',
    course: props.filters.course ?? '',
    topic: props.filters.topic ?? '',
    difficulty: props.filters.difficulty ?? '',
});

const topics = computed(() => {
    const list = props.courses.filter((c) => !f.course || c.id == f.course).flatMap((c) => c.topics);
    return list;
});

let timer;
function apply() {
    const query = Object.fromEntries(Object.entries(f).filter(([, v]) => v !== '' && v != null));
    router.get(route('problems.index'), query, { preserveState: true, preserveScroll: true, replace: true });
}
watch(() => f.search, () => { clearTimeout(timer); timer = setTimeout(apply, 300); });
watch(() => f.course, () => { f.topic = ''; apply(); });
watch(() => [f.topic, f.difficulty], apply);

const hasFilters = computed(() => Object.values(f).some((v) => v !== ''));
const reset = () => { f.search = f.course = f.topic = f.difficulty = ''; };
</script>

<template>
    <Head title="Problems" />
    <AppLayout>
        <h1 class="page-title">Problems</h1>
        <p class="mt-1 sm:text-lg text-muted">{{ problems.total }} {{ problems.total === 1 ? 'problem' : 'problems' }}{{ hasFilters ? ' match your filters' : ' across your courses' }}</p>

        <div class="mb-6 mt-5 grid grid-cols-2 items-center gap-2.5 sm:mt-8 sm:flex sm:flex-wrap">
            <input v-model="f.search" type="search" placeholder="Search by title" aria-label="Search problems" class="input col-span-2 sm:!w-auto sm:min-w-[14rem] sm:flex-1" />
            <select v-model="f.course" aria-label="Course" class="input col-span-2 sm:!w-auto sm:max-w-64">
                <option value="">All courses</option>
                <option v-for="c in courses" :key="c.id" :value="c.id">{{ c.code }} {{ c.name }}</option>
            </select>
            <select v-model="f.topic" aria-label="Topic" class="input sm:!w-auto sm:max-w-52">
                <option value="">All topics</option>
                <option v-for="t in topics" :key="t.id" :value="t.id">{{ t.name }}</option>
            </select>
            <select v-model="f.difficulty" aria-label="Difficulty" class="input sm:!w-auto">
                <option value="">Any difficulty</option>
                <option v-for="d in difficulties" :key="d.id" :value="d.id">{{ d.difficulty }}</option>
            </select>
            <button v-if="hasFilters" type="button" class="btn-ghost" @click="reset"><Icon name="x" :size="16" /> Clear</button>
        </div>

        <div class="sheet">
            <table v-if="problems.data.length">
                <thead>
                    <tr>
                        <th class="th w-10"><span class="sr-only">Status</span></th>
                        <th class="th">Title</th>
                        <th class="th hidden md:table-cell">Topics</th>
                        <th class="th hidden sm:table-cell">Course</th>
                        <th class="th w-28">Difficulty</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="p in problems.data" :key="p.id" class="ruled relative hover:bg-layer2/60">
                        <td class="td"><StatusIcon :status="p.status" /></td>
                        <td class="td py-3"><Link :href="route('problems.show', p.id)" class="font-medium after:absolute after:inset-0 hover:text-brand">{{ p.name }}</Link></td>
                        <td class="td hidden text-sm text-muted md:table-cell">{{ p.topics.map((t) => t.name).join(', ') }}</td>
                        <td class="td hidden sm:table-cell"><span class="font-mono text-[13px] text-muted">{{ p.course?.code }}</span></td>
                        <td class="td"><DifficultyBadge :name="p.difficulty?.difficulty" /></td>
                    </tr>
                </tbody>
            </table>
            <EmptyState v-else :title="hasFilters ? 'No problems match' : 'No problems yet'"
                :text="hasFilters ? 'Remove a filter or search for something else.' : 'Problems appear here once your courses have some.'" />
        </div>
        <Pagination :meta="problems" />
    </AppLayout>
</template>
