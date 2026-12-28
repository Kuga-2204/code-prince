<script setup>
import { ref, computed } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';

const props = defineProps({ title: String, help: String, postUrl: String, templateUrl: String, columns: Array });

const form = useForm({ file: null });
const input = ref(null);
const errors = computed(() => usePage().props.flash?.import_errors ?? []);

const open = ref(errors.value.length > 0);      // phones: folded, so the list is not pushed off screen

const upload = () => form.post(props.postUrl, {
    forceFormData: true,
    onSuccess: () => { form.reset(); if (input.value) input.value.value = ''; },
});
</script>

<template>
    <section class="card">
        <button type="button" class="flex min-h-12 w-full items-center justify-between px-4 text-left font-semibold sm:hidden" :aria-expanded="open || !!errors.length" @click="open = !open">
            {{ title }} <Icon name="chevron-down" :size="18" class="text-faint transition-transform" :class="open && 'rotate-180'" />
        </button>
        <div class="p-4 pt-1 sm:block sm:p-5" :class="!open && !errors.length && !form.errors.file && 'hidden'">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="hidden text-lg font-semibold sm:block">{{ title }}</h2>
                <p class="mt-1 max-w-[70ch] text-sm text-muted">{{ help }}</p>
            </div>
            <a :href="templateUrl" class="btn-secondary btn-sm"><Icon name="download" :size="15" /> Template</a>
        </div>
        <p v-if="columns" class="mt-3 text-sm text-muted">Columns, in order: {{ columns.join(', ') }}.</p>
        <form class="mt-4 flex flex-wrap items-center gap-3" @submit.prevent="upload">
            <input ref="input" type="file" accept=".xlsx,.csv" aria-label="Spreadsheet file" class="file-input" @input="form.file = $event.target.files[0]" />
            <button class="btn-primary btn-sm" :disabled="!form.file || form.processing">
                <Icon v-if="form.processing" name="loader" :size="15" class="animate-spin" /> {{ form.processing ? 'Importing' : 'Import' }}
            </button>
        </form>
        <p v-if="form.errors.file" class="field-error">{{ form.errors.file }}</p>
        <ul v-if="errors.length" class="mt-4 max-h-40 space-y-1 overflow-auto rounded-lg bg-danger/10 p-3 text-sm text-danger">
            <li v-for="(e, i) in errors" :key="i">{{ e }}</li>
        </ul>
        </div>
    </section>
</template>
