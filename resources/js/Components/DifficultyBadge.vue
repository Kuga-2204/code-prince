<script setup>
import { computed } from 'vue';

const props = defineProps({ name: String });
const cls = computed(() => ({ Easy: 'text-easy', Medium: 'text-medium', Hard: 'text-hard' }[props.name] ?? 'text-muted'));
</script>

<template>
    <span class="text-sm font-medium" :class="cls">{{ name }}</span>
</template>
