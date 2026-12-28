<script setup>
import { Link } from '@inertiajs/vue3';

// items: [{ label, value, note?, href?, cls? }]. A card with an href is clickable all over.
defineProps({ items: Array });
</script>

<template>
    <dl class="grid gap-3 sm:auto-cols-fr sm:grid-flow-col sm:grid-cols-none sm:gap-4" :class="items.length === 3 ? 'grid-cols-3' : 'grid-cols-2'">
        <div v-for="(s, i) in items" :key="s.label" class="card relative flex min-w-0 flex-col-reverse justify-end p-3.5 sm:p-5"
            :class="[s.href && 'transition-colors hover:border-brand', items.length % 2 && items.length !== 3 && i === items.length - 1 && 'col-span-2 sm:col-span-1']">
            <dt class="mt-2 text-sm leading-tight text-muted">
                <Link v-if="s.href" :href="s.href" class="font-medium text-brand after:absolute after:inset-0 after:rounded-xl">{{ s.label }}</Link>
                <template v-else>{{ s.label }}</template>
            </dt>
            <dd class="text-3xl font-semibold leading-none sm:text-4xl" :class="s.cls">{{ s.value }}<span v-if="s.note" class="ml-1.5 text-base font-normal leading-none text-faint sm:text-lg">{{ s.note }}</span></dd>
        </div>
    </dl>
</template>
