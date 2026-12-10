<script setup>
import Icon from './Icon.vue';
defineProps({ compact: Boolean });
</script>

<template>
    <span class="inline-flex items-center gap-2 font-semibold tracking-tight">
        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand text-black">
            <Icon name="code" :size="18" stroke="2.5" />
        </span>
        <span v-if="!compact" class="text-base text-fg">Code <span class="text-brand">Prince</span></span>
    </span>
</template>
