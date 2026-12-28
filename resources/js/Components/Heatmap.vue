<script setup>
import { computed, onMounted, ref } from 'vue';

const props = defineProps({ data: { type: Object, default: () => ({}) } });   // { 'YYYY-MM-DD': { total, accepted } }

const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
const nice = new Intl.DateTimeFormat('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
const plural = (n, word) => `${n} ${word}${n === 1 ? '' : 's'}`;

const weeks = computed(() => {
    const end = new Date();
    const start = new Date(end);
    start.setDate(start.getDate() - 364);
    start.setDate(start.getDate() - start.getDay());         // align to Sunday
    const out = [];
    for (let d = new Date(start); d <= end; ) {
        const week = [];
        for (let i = 0; i < 7; i++, d.setDate(d.getDate() + 1)) {
            const day = props.data[iso(d)] ?? { total: 0, accepted: 0 };
            week.push(d > end ? null : { ...day, month: d.getMonth(), date: iso(d) });
        }
        out.push(week);
    }
    return out;
});

// Written only for the day someone points at or taps: formatting 365 dates up front delays the page.
const describe = (c) => {
    const date = nice.format(new Date(c.date + 'T00:00'));
    return c.total ? `${date}: ${plural(c.total, 'submission')}, ${c.accepted} accepted` : `${date}: nothing submitted`;
};
const point = (e) => { const c = cellAt(e); if (c && !e.target.title) e.target.title = describe(c); };
const tap = (e) => { const c = cellAt(e); if (c) picked.value = describe(c); };
const cellAt = (e) => { const at = e.target.dataset?.at; return at ? weeks.value[Math.floor(at / 7)][at % 7] : null; };

const monthLabels = computed(() => {
    const starts = weeks.value.flatMap((w, i) => (i === 0 || weeks.value[i - 1][0].month !== w[0].month ? [i] : []));
    return starts
        .filter((at, k) => (starts[k + 1] ?? weeks.value.length) - at >= 3)      // no room for a label otherwise
        .map((at) => ({ at, name: new Date(weeks.value[at][0].date + 'T00:00').toLocaleString('en', { month: 'short' }) }));
});

const cls = ['bg-layer3/70', 'bg-brand/30', 'bg-brand/55', 'bg-brand/80', 'bg-brand'];
const level = (c) => (c.total === 0 ? 0 : c.total < 2 ? 1 : c.total < 4 ? 2 : c.total < 7 ? 3 : 4);
const total = computed(() => Object.values(props.data).reduce((a, c) => a + c.total, 0));
const days = computed(() => Object.keys(props.data).length);
const cols = computed(() => ({ gridTemplateColumns: `repeat(${weeks.value.length}, minmax(11px, 1fr))` }));

const picked = ref('');      // touch screens have no tooltip, so a tap names the day
const scroller = ref(null);
onMounted(() => { scroller.value.scrollLeft = scroller.value.scrollWidth; });      // phones: open on the most recent weeks
</script>

<template>
    <div v-inview>
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2 text-sm text-muted">
            <span>{{ plural(total, 'submission') }} on {{ plural(days, 'day') }} in the last year</span>
            <span class="flex items-center gap-1 text-xs">Fewer <i v-for="c in cls" :key="c" class="h-3 w-3 rounded-[2px]" :class="c"></i> More</span>
        </div>
        <div ref="scroller" class="overflow-x-auto pb-1">
            <div class="grid gap-[3px] text-xs text-faint" :style="cols">
                <span v-for="m in monthLabels" :key="m.at" class="w-0 whitespace-nowrap" :style="{ gridColumnStart: m.at + 1, gridRow: 1 }">{{ m.name }}</span>
            </div>
            <div class="wipe grid gap-[3px]" :style="cols" @pointerover="point" @click="tap">
                <div v-for="(w, i) in weeks" :key="i" class="grid gap-[3px]">
                    <i v-for="(c, j) in w" :key="j" class="aspect-square rounded-[2px]" :class="c && cls[level(c)]" :data-at="c ? i * 7 + j : undefined"></i>
                </div>
            </div>
        </div>
        <p v-if="picked" class="mt-2 text-sm text-muted" role="status">{{ picked }}</p>
    </div>
</template>
