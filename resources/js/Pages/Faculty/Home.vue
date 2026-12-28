<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { route } from '@/route';
import AppLayout from '@/Layouts/AppLayout.vue';
import EmptyState from '@/Components/EmptyState.vue';

defineProps({ courses: Array });
</script>

<template>
    <Head title="My courses" />
    <AppLayout>
        <h1 class="page-title">My courses</h1>
        <p v-if="courses.length" class="mt-1 text-lg text-muted">Open a course to see how your students are doing.</p>

        <div class="sheet mt-8">
            <Link v-for="c in courses" :key="c.id" :href="route('faculty.course', c.id)"
                class="group grid items-center gap-x-8 gap-y-3 border-b border-line px-3 py-5 transition-colors hover:bg-layer2/60 sm:grid-cols-[1fr_auto]">
                <div>
                    <p class="code-tag">{{ c.code }}</p>
                    <h2 class="mt-0.5 text-xl font-semibold leading-snug group-hover:text-brand">{{ c.name }}</h2>
                    <p v-if="c.classes.length" class="mt-1 text-muted">{{ c.classes.join('; ') }}</p>
                </div>
                <div class="flex gap-8 text-sm text-muted">
                    <p class="w-20"><span class="block text-2xl font-semibold text-fg tabular-nums">{{ c.students }}</span>students</p>
                    <p class="w-20"><span class="block text-2xl font-semibold text-fg tabular-nums">{{ c.problems }}</span>problems</p>
                </div>
            </Link>
            <EmptyState v-if="!courses.length" title="No courses are assigned to you yet" text="Ask the administrator to add your courses to your faculty record." />
        </div>
    </AppLayout>
</template>
