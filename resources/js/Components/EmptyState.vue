<script setup>
defineProps({ title: String, text: String });
</script>

<template>
    <div class="max-w-lg px-3 py-8">
        <p class="font-semibold">{{ title }}</p>
        <p v-if="text" class="mt-1 text-muted">{{ text }}</p>
        <div v-if="$slots.default" class="mt-4"><slot /></div>
    </div>
</template>
