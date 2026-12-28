<script setup>
import { ref, watch } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { route } from '@/route';
import Modal from './Modal.vue';
import Icon from './Icon.vue';
import { ask } from '@/Composables/useConfirm';

// student: null = create, otherwise the row being edited
const props = defineProps({ show: Boolean, student: Object, courses: Array, faculty: Array });
const emit = defineEmits(['close']);

const blank = () => ({ reg_no: '', name: '', email: '', year: '', dept: '', section: '', phone: '', course_ids: [], faculty_ids: [] });
const form = useForm(blank());
const loading = ref(false);

watch(() => [props.show, props.student?.id], async ([open]) => {
    if (!open) return;
    form.clearErrors();
    if (!props.student) { form.defaults(blank()).reset(); return; }
    loading.value = true;
    const { data } = await axios.get(route('admin.students.show', props.student.id));
    form.defaults({ ...blank(), ...data, year: data.year ?? '', dept: data.dept ?? '', section: data.section ?? '', phone: data.phone ?? '' }).reset();
    loading.value = false;
});

const toggle = (list, id) => { const i = list.indexOf(id); i < 0 ? list.push(id) : list.splice(i, 1); };
const done = { preserveScroll: true, onSuccess: () => emit('close') };
const save = () => props.student ? form.put(route('admin.students.update', props.student.id), done) : form.post(route('admin.students.store'), done);
const reset = async () => {
    if (await ask({ title: `Reset ${props.student.name}'s password?`, text: 'A new temporary password is emailed to them.', action: 'Reset password' }))
        router.post(route('admin.accounts.reset', props.student.id), {}, done);
};
const remove = async () => {
    if (await ask({ title: `Delete ${props.student.name}?`, text: 'All of their submissions are deleted too. This cannot be undone.', action: 'Delete student', danger: true }))
        router.delete(route('admin.students.destroy', props.student.id), done);
};
</script>

<template>
    <Modal :show="show" max-width="2xl" @close="emit('close')">
        <form class="p-4 sm:p-6" @submit.prevent="save">
            <h2 class="section-title">{{ student ? 'Edit student' : 'Add student' }}</h2>
            <p v-if="!student" class="mt-1 text-sm text-muted">A temporary password is generated and emailed to the student.</p>
            <div v-if="loading" class="py-10 text-center text-muted"><Icon name="loader" class="mx-auto animate-spin" :size="20" /></div>
            <div v-else class="mt-5 grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="f-reg_no">Reg no</label><input id="f-reg_no" v-model="form.reg_no" class="input font-mono" required /><p v-if="form.errors.reg_no" class="field-error">{{ form.errors.reg_no }}</p></div>
                <div><label class="label" for="f-name">Name</label><input id="f-name" v-model="form.name" class="input" required /><p v-if="form.errors.name" class="field-error">{{ form.errors.name }}</p></div>
                <div class="sm:col-span-2"><label class="label" for="f-email">Email</label><input id="f-email" v-model="form.email" type="email" class="input" required /><p v-if="form.errors.email" class="field-error">{{ form.errors.email }}</p></div>
                <div><label class="label" for="f-dept">Dept <span class="font-normal text-faint">(optional)</span></label><input id="f-dept" v-model="form.dept" class="input" placeholder="CSE" /></div>
                <div class="grid grid-cols-2 gap-3">
                    <div><label class="label" for="f-year">Year <span class="font-normal text-faint">(optional)</span></label><input id="f-year" v-model="form.year" type="number" min="1" max="10" class="input" /><p v-if="form.errors.year" class="field-error">{{ form.errors.year }}</p></div>
                    <div><label class="label" for="f-section">Section <span class="font-normal text-faint">(optional)</span></label><input id="f-section" v-model="form.section" class="input" placeholder="A" /></div>
                </div>
                <div class="sm:col-span-2"><label class="label" for="f-phone">Phone <span class="font-normal text-faint">(optional)</span></label><input id="f-phone" v-model="form.phone" class="input" /></div>

                <div class="sm:col-span-2">
                    <label class="label">Courses</label>
                    <div class="flex flex-wrap gap-1.5">
                        <label v-for="c in courses" :key="c.id" class="pick" :class="form.course_ids.includes(c.id) && 'pick-on'">
                            <input type="checkbox" class="sr-only" :checked="form.course_ids.includes(c.id)" @change="toggle(form.course_ids, c.id)" /> {{ c.code }}
                        </label>
                        <span v-if="!courses.length" class="text-xs text-muted">No courses yet. Create one first.</span>
                    </div>
                </div>
                <div class="sm:col-span-2">
                    <label class="label">Faculty</label>
                    <div class="flex flex-wrap gap-1.5">
                        <label v-for="f in faculty" :key="f.id" class="pick" :class="form.faculty_ids.includes(f.id) && 'pick-on'">
                            <input type="checkbox" class="sr-only" :checked="form.faculty_ids.includes(f.id)" @change="toggle(form.faculty_ids, f.id)" /> {{ f.faculty_id }} {{ f.name }}
                        </label>
                        <span v-if="!faculty.length" class="text-xs text-muted">No faculty yet.</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-2">
                <div v-if="student" class="flex gap-2">
                    <button type="button" class="btn-secondary btn-sm" @click="reset"><Icon name="refresh" :size="14" /> Reset password</button>
                    <button type="button" class="btn-danger btn-sm" @click="remove"><Icon name="trash" :size="14" /> Delete</button>
                </div>
                <span v-else></span>
                <div class="flex gap-2">
                    <button type="button" class="btn-ghost" @click="emit('close')">Cancel</button>
                    <button class="btn-primary" :disabled="form.processing || loading">{{ student ? 'Save changes' : 'Add student' }}</button>
                </div>
            </div>
        </form>
    </Modal>
</template>
