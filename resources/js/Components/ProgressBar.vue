<script setup>
import { computed } from 'vue';

// One cell per problem while they still fit, a plain bar after that.
const props = defineProps({ value: Number, max: Number, color: { type: String, default: 'bg-brand' }, cells: { type: Number, default: 24 }, verdict: Boolean });
const pct = computed(() => (props.max ? Math.min(100, Math.round((props.value / props.max) * 100)) : 0));
</script>

<template>
    <div v-inview role="progressbar" :aria-valuenow="value" aria-valuemin="0" :aria-valuemax="max" class="flex h-2 w-full gap-[3px]" :class="!verdict && max <= cells && 'wipe'">
        <template v-if="max > 0 && max <= cells">
            <i v-for="n in max" :key="n" class="flex-1 rounded-[1px]" :class="n <= value ? [color, verdict && 'cell-lit'] : 'bg-layer3'" :style="verdict && { animationDelay: `${n * Math.min(70, 800 / max)}ms` }"></i>
        </template>
        <div v-else class="flex-1 overflow-hidden rounded-[1px] bg-layer3">
            <div class="grow h-full" :class="color" :style="{ width: pct + '%' }"></div>
        </div>
    </div>
</template>
