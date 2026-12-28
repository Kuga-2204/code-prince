<script setup>
/**
 * Resizable two-pane container. direction="horizontal" puts panes side by side.
 * The size of the first pane is a percentage and is persisted per `storageKey`.
 */
import { onBeforeUnmount, ref } from 'vue';

const props = defineProps({
    direction: { type: String, default: 'horizontal' },
    initial: { type: Number, default: 50 },
    min: { type: Number, default: 20 },
    max: { type: Number, default: 80 },
    storageKey: String,
    only: String,        // 'first' | 'second': show just that pane (phones); the other stays mounted
});

const saved = props.storageKey ? Number(localStorage.getItem('split:' + props.storageKey)) : 0;
const size = ref(saved >= props.min && saved <= props.max ? saved : props.initial);
const root = ref(null);
const dragging = ref(false);
const horizontal = props.direction === 'horizontal';

function onMove(e) {
    const rect = root.value.getBoundingClientRect();
    const pos = horizontal ? e.clientX - rect.left : e.clientY - rect.top;
    const total = horizontal ? rect.width : rect.height;
    size.value = Math.min(props.max, Math.max(props.min, (pos / total) * 100));
}
function stop() {
    dragging.value = false;
    window.removeEventListener('pointermove', onMove);
    window.removeEventListener('pointerup', stop);
    if (props.storageKey) localStorage.setItem('split:' + props.storageKey, String(Math.round(size.value)));
}
function start(e) {
    e.preventDefault();
    dragging.value = true;
    window.addEventListener('pointermove', onMove);
    window.addEventListener('pointerup', stop);
}
function onKey(e) {
    const step = { [horizontal ? 'ArrowLeft' : 'ArrowUp']: -4, [horizontal ? 'ArrowRight' : 'ArrowDown']: 4 }[e.key];
    if (!step) return;
    e.preventDefault();
    size.value = Math.min(props.max, Math.max(props.min, size.value + step));
    stop();
}
onBeforeUnmount(stop);
</script>

<template>
    <div ref="root" class="flex h-full w-full min-h-0 min-w-0" :class="[horizontal ? 'flex-row' : 'flex-col', dragging && 'select-none']">
        <div v-show="only !== 'second'" class="min-h-0 min-w-0 overflow-hidden" :class="only && 'flex-1'" :style="only ? undefined : { [horizontal ? 'width' : 'height']: `calc(${size}% - 0.5px)` }">
            <slot name="first" />
        </div>
        <div
            v-if="!only"
            class="group relative z-20 shrink-0 touch-none bg-line"
            role="separator" tabindex="0" :aria-orientation="horizontal ? 'vertical' : 'horizontal'" aria-label="Resize panels"
            :aria-valuenow="Math.round(size)" :aria-valuemin="min" :aria-valuemax="max"
            :class="horizontal ? 'w-px cursor-col-resize' : 'h-px cursor-row-resize'"
            @pointerdown="start" @keydown="onKey"
        >
            <!-- 11px grab area around a 1px line -->
            <div class="absolute" :class="horizontal ? '-inset-x-[5px] inset-y-0 [@media(pointer:coarse)]:-inset-x-3' : '-inset-y-[5px] inset-x-0'"></div>
            <div class="pointer-events-none absolute bg-brand transition-opacity group-hover:opacity-100"
                :class="[horizontal ? '-inset-x-px inset-y-0' : '-inset-y-px inset-x-0', dragging ? 'opacity-100' : 'opacity-0']"></div>
        </div>
        <div v-show="only !== 'first'" class="min-h-0 min-w-0 flex-1 overflow-hidden">
            <slot name="second" />
        </div>
    </div>
</template>
