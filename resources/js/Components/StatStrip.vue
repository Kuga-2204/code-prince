<script setup>
import { Link } from '@inertiajs/vue3';

// items: [{ label, value, note?, href?, cls? }]
defineProps({ items: Array });
</script>

<template>
    <dl class="flex flex-wrap gap-x-10 gap-y-5 sm:gap-x-14">
        <div v-for="s in items" :key="s.label" class="flex flex-col-reverse">
            <dt class="mt-1 text-sm text-muted">
                <Link v-if="s.href" :href="s.href" class="link">{{ s.label }}</Link>
                <template v-else>{{ s.label }}</template>
            </dt>
            <dd class="text-4xl font-semibold leading-none" :class="s.cls">{{ s.value }}<span v-if="s.note" class="ml-1.5 text-lg font-normal leading-none text-faint">{{ s.note }}</span></dd>
        </div>
    </dl>
</template>
