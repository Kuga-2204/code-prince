<script setup>
import { computed, ref } from 'vue';
import Icon from './Icon.vue';
// f: reactive filter object from useFilters; selects: [{ key, label, options: [{value,label}] }]
const props = defineProps({ f: Object, selects: Array });
defineEmits(['clear']);
const active = computed(() => Object.values(props.f).some((v) => v !== '' && v != null));
const chosen = computed(() => props.selects.filter((s) => props.f[s.key]).length);
const open = ref(chosen.value > 0);      // phones: the dropdowns fold away behind a button
</script>

<template>
    <div class="mb-5 grid grid-cols-2 items-end gap-3 sm:flex sm:flex-wrap">
        <div class="col-span-2 sm:min-w-52 sm:flex-1">
            <label class="label" for="filter-search">Search</label>
            <input id="filter-search" v-model="f.search" type="search" class="input" placeholder="Name, reg no or email" />
        </div>
        <button type="button" class="btn-secondary sm:!hidden" :aria-expanded="open" @click="open = !open">
            <Icon name="filter" :size="16" /> Filters{{ chosen ? ` (${chosen})` : '' }}
        </button>
        <button v-if="active" type="button" class="btn-ghost sm:!hidden" @click="$emit('clear')">Clear</button>
        <span v-else class="sm:hidden"></span>
        <div v-for="s in selects" :key="s.key" :class="!open && 'hidden sm:block'">
            <label class="label" :for="`filter-${s.key}`">{{ s.label }}</label>
            <select :id="`filter-${s.key}`" v-model="f[s.key]" class="input sm:!w-auto sm:min-w-24 sm:max-w-52">
                <option value="">All</option>
                <option v-for="o in s.options" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
        </div>
        <button v-if="active" type="button" class="btn-ghost !hidden sm:!inline-flex" @click="$emit('clear')"><Icon name="x" :size="16" /> Clear</button>
    </div>
</template>
