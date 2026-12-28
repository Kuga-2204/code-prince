<script setup>
import { computed, ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import { route } from '@/route';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import ImportPanel from '@/Components/ImportPanel.vue';
import FilterBar from '@/Components/FilterBar.vue';
import StudentTable from '@/Components/StudentTable.vue';
import StudentFormModal from '@/Components/StudentFormModal.vue';
import Icon from '@/Components/Icon.vue';
import StatStrip from '@/Components/StatStrip.vue';
import { useFilters } from '@/Composables/useFilters';

const props = defineProps({ students: Object, summary: Object, filters: Object, options: Object, unknownFaculty: Boolean });

const { f, clear } = useFilters(() => route('admin.students.index'), props.filters, ['search', 'year', 'dept', 'section', 'course', 'faculty']);
const modal = ref({ show: false, student: null });
const openForm = (student = null) => (modal.value = { show: true, student });
const opt = (a) => a.map((v) => ({ value: v, label: v }));
const selects = computed(() => [
    { key: 'year', label: 'Year', options: opt(props.options.years) },
    { key: 'dept', label: 'Dept', options: opt(props.options.depts) },
    { key: 'section', label: 'Section', options: opt(props.options.sections) },
    { key: 'course', label: 'Course', options: props.options.courses.map((c) => ({ value: c.id, label: c.code })) },
    { key: 'faculty', label: 'Faculty', options: props.options.faculty.map((x) => ({ value: x.faculty_id, label: `${x.faculty_id} ${x.name}` })) },
]);
const stats = computed(() => [
    { label: 'Students', value: props.summary.count },
    { label: 'Solved at least one', value: props.summary.active },
    { label: 'Problems solved in total', value: props.summary.solved },
]);
</script>

<template>
    <Head title="Students" />
    <AdminLayout title="Students">
        <template #actions><button class="btn-primary btn-sm" @click="openForm()"><Icon name="plus" :size="15" /> Add student</button></template>
        <ImportPanel title="Import from a spreadsheet" :post-url="route('admin.students.import')" :template-url="route('admin.students.template')"
            :columns="['Reg No', 'Name', 'Year', 'Dept', 'Section', 'Gmail Id', 'Phone No', 'Courses', 'Faculty Ids']"
            help="Upload an .xlsx or .csv file. Separate several courses or faculty IDs with commas. A row whose reg no already exists updates that student. Import faculty first, so their IDs are recognised." />

        <StatStrip class="mb-8 mt-10" :items="stats" />

        <FilterBar :f="f" :selects="selects" @clear="clear" />
        <p v-if="unknownFaculty" class="mb-3 text-xs text-danger">No faculty member has that ID.</p>
        <StudentTable :students="students" editable @edit="openForm" />
        <StudentFormModal :show="modal.show" :student="modal.student" :courses="options.courses" :faculty="options.faculty" @close="modal.show = false" />
    </AdminLayout>
</template>
