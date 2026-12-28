<script setup>
import { useCount } from '@/Composables/motion';

const props = defineProps({ value: [Number, String] });
const shown = useCount(() => props.value);
</script>

<template><span :aria-label="String(value)">{{ shown }}</span></template>
