<script setup>
const checked = defineModel('checked', { type: [Array, Boolean], required: true });
defineProps({ value: { default: null } });
</script>

<template>
    <input type="checkbox" :value="value" v-model="checked" />
</template>
