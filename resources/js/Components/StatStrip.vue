<script setup>
import { Link } from '@inertiajs/vue3';
import CountUp from './CountUp.vue';

// items: [{ label, value, note?, href?, cls? }]
defineProps({ items: Array });
</script>

<template>
    <dl class="grid gap-x-4 gap-y-5 sm:flex sm:flex-wrap sm:gap-x-14" :class="items.length === 4 ? 'grid-cols-4' : 'grid-cols-3'">
        <div v-for="s in items" :key="s.label" class="flex flex-col-reverse justify-end">
            <dt class="mt-1 text-sm leading-tight text-muted">
                <Link v-if="s.href" :href="s.href" class="link">{{ s.label }}</Link>
                <template v-else>{{ s.label }}</template>
            </dt>
            <dd class="text-3xl sm:text-4xl font-semibold leading-none" :class="s.cls"><CountUp :value="s.value" /><span v-if="s.note" class="ml-1.5 text-lg font-normal leading-none text-faint">{{ s.note }}</span></dd>
        </div>
    </dl>
</template>
