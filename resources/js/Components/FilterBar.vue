<script setup>
import { computed } from 'vue';
import Icon from './Icon.vue';
// f: reactive filter object from useFilters; selects: [{ key, label, options: [{value,label}] }]
const props = defineProps({ f: Object, selects: Array });
defineEmits(['clear']);
const active = computed(() => Object.values(props.f).some((v) => v !== '' && v != null));
</script>

<template>
    <div class="mb-5 flex flex-wrap items-end gap-3">
        <div class="min-w-52 flex-1">
            <label class="label" for="filter-search">Search</label>
            <input id="filter-search" v-model="f.search" type="search" class="input" placeholder="Name, reg no or email" />
        </div>
        <div v-for="s in selects" :key="s.key">
            <label class="label" :for="`filter-${s.key}`">{{ s.label }}</label>
            <select :id="`filter-${s.key}`" v-model="f[s.key]" class="input !w-auto min-w-24 max-w-52">
                <option value="">All</option>
                <option v-for="o in s.options" :key="o.value" :value="o.value">{{ o.label }}</option>
            </select>
        </div>
        <button v-if="active" type="button" class="btn-ghost" @click="$emit('clear')"><Icon name="x" :size="16" /> Clear</button>
    </div>
</template>
