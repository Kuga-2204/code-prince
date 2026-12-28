<script setup>
import { Link } from '@inertiajs/vue3';
import CountUp from './CountUp.vue';

// items: [{ label, value, note?, href?, cls? }]. A card with an href is clickable all over.
defineProps({ items: Array });
</script>

<template>
    <dl class="grid gap-3 sm:auto-cols-fr sm:grid-flow-col sm:grid-cols-none sm:gap-4" :class="items.length === 3 ? 'grid-cols-3' : 'grid-cols-2'">
        <div v-for="(s, i) in items" :key="s.label" class="stat card relative flex min-w-0 flex-col-reverse justify-end p-3.5 shadow-[0_1px_2px_rgb(10_18_50/0.05),0_8px_20px_-14px_rgb(10_18_50/0.25)] sm:p-5"
            :class="[s.href && 'stat-link', items.length % 2 && items.length !== 3 && i === items.length - 1 && 'col-span-2 sm:col-span-1']" :style="{ animationDelay: `${i * 60}ms` }">
            <dt class="mt-2 text-sm leading-tight text-muted">
                <Link v-if="s.href" :href="s.href" class="font-medium text-brand after:absolute after:inset-0 after:rounded-xl">{{ s.label }}</Link>
                <template v-else>{{ s.label }}</template>
            </dt>
            <dd class="text-3xl font-semibold leading-none sm:text-4xl" :class="s.cls"><CountUp :value="s.value" /><span v-if="s.note" class="ml-1.5 text-base font-normal leading-none text-faint sm:text-lg">{{ s.note }}</span></dd>
        </div>
    </dl>
</template>

<style scoped>
.stat { animation: rise-in 0.5s var(--ease) backwards; }
.stat-link { transition: transform 0.25s var(--ease), border-color 0.2s, box-shadow 0.25s; }
.stat-link:active { transform: scale(0.98); }
@media (hover: hover) {
    .stat-link:hover { transform: translateY(-3px); border-color: rgb(var(--brand) / 0.55); box-shadow: 0 18px 32px -18px rgb(10 18 50 / 0.45); }
}
</style>
