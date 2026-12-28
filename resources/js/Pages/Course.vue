<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Icon.vue';
import StatusIcon from '@/Components/StatusIcon.vue';
import DifficultyBadge from '@/Components/DifficultyBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({ course: Object, topics: Array, untopiced: Array });

const groups = computed(() => [
    ...props.topics.filter((t) => t.problems.length).map((t) => ({ key: t.id, name: t.name, problems: t.problems })),
    ...(props.untopiced.length ? [{ key: 'other', name: 'Other problems', problems: props.untopiced }] : []),
]);
const count = (g) => g.problems.filter((p) => p.status === 'solved').length;
</script>

<template>
    <Head :title="course.code" />
    <AppLayout>
        <Link :href="route('dashboard')" class="back-link"><Icon name="arrow-left" :size="15" /> Courses</Link>
        <p class="code-tag">{{ course.code }}</p>
        <h1 class="page-title mt-1">{{ course.name }}</h1>
        <p v-if="course.description" class="mt-2 max-w-[65ch] text-lg text-muted">{{ course.description }}</p>

        <div v-if="groups.length" class="mt-10 space-y-10">
            <section v-for="g in groups" :key="g.key" class="grid gap-x-10 gap-y-3 md:grid-cols-[14rem_1fr]">
                <header class="md:pt-3">
                    <h2 class="section-title">{{ g.name }}</h2>
                    <p class="text-sm text-muted">{{ count(g) }} of {{ g.problems.length }} solved</p>
                </header>
                <ul class="sheet">
                    <li v-for="p in g.problems" :key="p.id" class="ruled">
                        <Link :href="route('problems.show', p.id)" class="group flex items-center gap-3 px-3 py-3 transition-colors hover:bg-layer2/60">
                            <StatusIcon :status="p.status" />
                            <span class="flex-1 text-base font-medium group-hover:text-brand">{{ p.name }}</span>
                            <DifficultyBadge :name="p.difficulty?.difficulty" />
                        </Link>
                    </li>
                </ul>
            </section>
        </div>
        <div v-else class="sheet mt-10">
            <EmptyState title="No problems yet" text="Nothing has been published for this course so far." />
        </div>
    </AppLayout>
</template>
