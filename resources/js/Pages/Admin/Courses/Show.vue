<script setup>
import { ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Icon from '@/Components/Icon.vue';
import EmptyState from '@/Components/EmptyState.vue';
import DifficultyBadge from '@/Components/DifficultyBadge.vue';
import { ask } from '@/Composables/useConfirm';

const props = defineProps({ course: Object, topics: Array, problems: Array, students: Array });

const settings = useForm({ code: props.course.code, name: props.course.name, description: props.course.description ?? '', is_active: !!props.course.is_active });
const saveSettings = () => settings.put(route('admin.courses.update', props.course.id), { preserveScroll: true });

const topic = useForm({ name: '' });
const addTopic = () => topic.post(route('admin.courses.topics.store', props.course.id), { preserveScroll: true, onSuccess: () => topic.reset() });
const delTopic = async (t) => (await ask({ title: `Delete the topic ${t.name}?`, text: 'Its problems stay in the course.', action: 'Delete topic', danger: true })) && router.delete(route('admin.topics.destroy', t.id), { preserveScroll: true });

const enroll = useForm({ emails: '', file: null });
const fileInput = ref(null);
const addStudents = () => enroll.post(route('admin.courses.students.add', props.course.id), {
    forceFormData: true, preserveScroll: true,
    onSuccess: () => { enroll.reset(); if (fileInput.value) fileInput.value.value = ''; },
});
const removeStudent = async (s) => (await ask({ title: `Remove ${s.name} from ${props.course.code}?`, text: 'Their account and submissions are kept.', action: 'Remove', danger: true })) && router.delete(route('admin.courses.students.remove', { course: props.course.id, user: s.id }), { preserveScroll: true });

const deleteCourse = async () => (await ask({ title: `Delete ${props.course.code}?`, text: 'This cannot be undone.', action: 'Delete course', danger: true })) && router.delete(route('admin.courses.destroy', props.course.id));
</script>

<template>
    <Head :title="course.code" />
    <AdminLayout :title="course.name" :subtitle="course.code">
        <template #actions>
            <Link :href="route('admin.problems.create', { course: course.id })" class="btn-primary btn-sm"><Icon name="plus" :size="15" /> Add problem</Link>
        </template>

        <div class="grid gap-x-12 gap-y-12 lg:grid-cols-[1.9fr_1fr]">
            <div class="min-w-0 space-y-12">
                <section>
                    <h2 class="section-title mb-3">{{ problems.length }} {{ problems.length === 1 ? 'problem' : 'problems' }}</h2>
                    <div class="sheet stack"><table v-if="problems.length">
                        <thead><tr><th class="th">Problem</th><th class="th">Difficulty</th><th class="th text-right">Tests</th><th class="th">Status</th><th class="th"><span class="sr-only">Actions</span></th></tr></thead>
                        <tbody>
                            <tr v-for="p in problems" :key="p.id" class="ruled">
                                <td class="td cell-main"><Link :href="route('admin.problems.edit', p.id)" class="font-medium hover:text-brand">{{ p.name }}</Link></td>
                                <td class="td"><DifficultyBadge :name="p.difficulty?.difficulty" /></td>
                                <td class="td text-right tabular-nums" data-l="Tests" :class="p.testcases_count ? 'text-muted' : 'font-medium text-danger'">{{ p.testcases_count || 'None' }}</td>
                                <td class="td"><span :class="p.is_published ? 'text-ok' : 'text-faint'">{{ p.is_published ? 'Published' : 'Draft' }}</span></td>
                                <td class="td cell-act text-right whitespace-nowrap">
                                    <Link :href="route('admin.problems.testcases', p.id)" class="btn-ghost btn-sm">Test cases</Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <EmptyState v-else title="No problems in this course" text="Add a problem, then upload its test cases from a CSV file." /></div>
                </section>

                <section>
                    <h2 class="section-title mb-3">{{ students.length }} {{ students.length === 1 ? 'student' : 'students' }}</h2>
                    <div class="sheet max-h-[30rem] overflow-auto">
                        <table v-if="students.length">
                            <tbody>
                                <tr v-for="s in students" :key="s.id" class="ruled">
                                    <td class="td"><p class="font-medium">{{ s.name }}</p><p class="text-xs text-faint">{{ s.email }}</p></td>
                                    <td class="td text-right"><button type="button" class="btn-ghost btn-sm" :aria-label="`Remove ${s.name}`" @click="removeStudent(s)">Remove</button></td>
                                </tr>
                            </tbody>
                        </table>
                        <EmptyState v-else title="No students enrolled" text="Enrol existing students here, or import a student sheet from the Students page." />
                    </div>
                </section>
            </div>

            <div class="space-y-6">
                <section class="card p-5">
                    <h2 class="text-lg font-semibold">Enrol students</h2>
                    <p class="mt-1 text-xs text-muted">Paste email addresses, one per line. Each student needs an account first; import new ones from the Students page.</p>
                    <form @submit.prevent="addStudents">
                        <textarea v-model="enroll.emails" aria-label="Student emails" rows="5" class="input mt-4 font-mono text-xs" placeholder="alice@college.edu&#10;bob@college.edu"></textarea>
                        <label class="label mt-4" for="enrol-file">Or upload a CSV with one email per row</label>
                        <input id="enrol-file" ref="fileInput" type="file" accept=".csv,.txt" class="file-input"
                            @input="enroll.file = $event.target.files[0]" />
                        <p v-if="enroll.errors.emails || enroll.errors.file" class="field-error">{{ enroll.errors.emails || enroll.errors.file }}</p>
                        <button class="btn-primary mt-5 w-full" :disabled="enroll.processing || (!enroll.emails && !enroll.file)">Enrol</button>
                    </form>
                </section>

                <section class="card p-5">
                    <h2 class="text-lg font-semibold">Topics</h2>
                    <ul class="mt-2">
                        <li v-for="t in topics" :key="t.id" class="flex items-center justify-between border-b border-line py-1">
                            <span>{{ t.name }} <span class="ml-1 text-sm text-faint">{{ t.problems_count }}</span></span>
                            <button type="button" class="btn-ghost btn-icon hover:!text-danger" :aria-label="`Delete topic ${t.name}`" @click="delTopic(t)"><Icon name="trash" :size="16" /></button>
                        </li>
                        <li v-if="!topics.length" class="py-1 text-sm text-muted">No topics yet.</li>
                    </ul>
                    <form class="mt-3 flex gap-2" @submit.prevent="addTopic">
                        <input v-model="topic.name" class="input" aria-label="New topic" placeholder="New topic" />
                        <button class="btn-secondary" :disabled="!topic.name || topic.processing">Add</button>
                    </form>
                    <p v-if="topic.errors.name" class="field-error">{{ topic.errors.name }}</p>
                </section>

                <section class="card p-5">
                    <h2 class="text-lg font-semibold">Course settings</h2>
                    <form class="mt-4 space-y-3" @submit.prevent="saveSettings">
                        <div><label class="label" for="f-code">Code</label><input id="f-code" v-model="settings.code" class="input font-mono uppercase" required /><p v-if="settings.errors.code" class="field-error">{{ settings.errors.code }}</p></div>
                        <div><label class="label" for="f-name">Name</label><input id="f-name" v-model="settings.name" class="input" required /></div>
                        <div><label class="label" for="f-description">Description</label><textarea id="f-description" v-model="settings.description" rows="3" class="input"></textarea></div>
                        <label class="flex items-center gap-2 text-sm text-muted"><input v-model="settings.is_active" type="checkbox" /> Visible to students</label>
                        <button class="btn-primary w-full" :disabled="settings.processing">Save changes</button>
                    </form>
                    <button class="btn-danger mt-3 w-full" @click="deleteCourse">Delete course</button>
                </section>
            </div>
        </div>
    </AdminLayout>
</template>
