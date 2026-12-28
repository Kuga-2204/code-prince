<script setup>
import { ref } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import Icon from '@/Components/Icon.vue';
import Modal from '@/Components/Modal.vue';
import EmptyState from '@/Components/EmptyState.vue';

defineProps({ courses: Array });

const show = ref(false);
const form = useForm({ code: '', name: '', description: '', is_active: true });
const submit = () => form.post(route('admin.courses.store'), { onSuccess: () => { show.value = false; form.reset(); } });
</script>

<template>
    <Head title="Courses" />
    <AdminLayout title="Courses">
        <template #actions>
            <button class="btn-primary btn-sm" @click="show = true"><Icon name="plus" :size="15" /> New course</button>
        </template>

        <div v-if="courses.length" class="sheet stack">
            <table>
                <thead>
                    <tr><th class="th">Course</th><th class="th text-right">Topics</th><th class="th text-right">Problems</th><th class="th text-right">Students</th><th class="th pl-8">Status</th></tr>
                </thead>
                <tbody>
                    <tr v-for="c in courses" :key="c.id" class="ruled">
                        <td class="td cell-main">
                            <Link :href="route('admin.courses.show', c.id)" class="group">
                                <span class="code-tag block">{{ c.code }}</span>
                                <span class="font-medium group-hover:text-brand">{{ c.name }}</span>
                            </Link>
                        </td>
                        <td class="td text-right tabular-nums text-muted" data-l="Topics">{{ c.topics_count }}</td>
                        <td class="td text-right tabular-nums text-muted" data-l="Problems">{{ c.problems_count }}</td>
                        <td class="td text-right tabular-nums text-muted" data-l="Students">{{ c.students_count }}</td>
                        <td class="td sm:pl-8"><span :class="c.is_active ? 'text-ok' : 'text-faint'">{{ c.is_active ? 'Active' : 'Archived' }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-else class="sheet">
            <EmptyState title="No courses yet" text="Create a course, then add its topics, problems and students.">
                <button class="btn-primary" @click="show = true"><Icon name="plus" :size="16" /> New course</button>
            </EmptyState>
        </div>

        <Modal :show="show" max-width="lg" @close="show = false">
            <form class="p-6" @submit.prevent="submit">
                <h2 class="section-title">New course</h2>
                <div class="mt-5 space-y-4">
                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="label" for="f-code">Code</label>
                            <input id="f-code" v-model="form.code" class="input font-mono uppercase" placeholder="CS101" required />
                            <p v-if="form.errors.code" class="field-error">{{ form.errors.code }}</p>
                        </div>
                        <div class="col-span-2">
                            <label class="label" for="f-name">Name</label>
                            <input id="f-name" v-model="form.name" class="input" placeholder="Introduction to Programming" required />
                            <p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="label" for="f-description">Description <span class="font-normal text-faint">(optional)</span></label>
                        <textarea id="f-description" v-model="form.description" rows="3" class="input"></textarea>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-ghost" @click="show = false">Cancel</button>
                    <button class="btn-primary" :disabled="form.processing">Create course</button>
                </div>
            </form>
        </Modal>
    </AdminLayout>
</template>
