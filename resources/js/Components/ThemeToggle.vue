<script setup>
import Icon from './Icon.vue';
import { useTheme } from '@/Composables/useTheme';

const { theme, toggle } = useTheme();
</script>

<template>
    <button type="button" class="inline-flex h-10 w-10 items-center justify-center rounded-lg opacity-80 transition hover:opacity-100"
        :aria-label="theme === 'dark' ? 'Switch to light theme' : 'Switch to dark theme'"
        :title="theme === 'dark' ? 'Light theme' : 'Dark theme'" @click="toggle">
        <Icon :name="theme === 'dark' ? 'sun' : 'moon'" />
    </button>
</template>
