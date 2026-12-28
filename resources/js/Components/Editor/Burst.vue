<script setup>
import { onBeforeUnmount, ref } from 'vue';
import { calm } from '@/Composables/motion';

/**
 * fire(el): small squares in the crest colours fly up from el (the row of passed test cases) and fall away.
 * Drawn on one canvas above the page that never takes clicks and is removed when the last piece is gone.
 */
const COLORS = ['#ffd91a', '#ffd91a', '#1a42be', '#6f97ff', '#17a35a', '#ffffff'];
const on = ref(false);
const canvas = ref(null);
let frame;

function fire(el) {
    if (!el || calm()) return;
    cancelAnimationFrame(frame);
    const box = el.getBoundingClientRect();
    if (!box.width) return;
    on.value = true;
    requestAnimationFrame(() => {
        const c = canvas.value; if (!c) return;
        const scale = Math.min(2, devicePixelRatio); const w = innerWidth; const h = innerHeight;
        c.width = w * scale; c.height = h * scale;
        const g = c.getContext('2d'); g.scale(scale, scale);
        const lift = Math.min(980, Math.max(560, box.top * 1.5));
        const pieces = Array.from({ length: w < 640 ? 70 : 120 }, (_, i) => ({
            x: box.left + Math.random() * box.width, y: box.top + 4, born: Math.random() * 0.22,
            vx: (Math.random() - 0.5) * 420, vy: -lift * (0.45 + Math.random() * 0.55),
            size: 5 + Math.random() * 6, turn: Math.random() * 6, spin: (Math.random() - 0.5) * 12, flip: 4 + Math.random() * 7, color: COLORS[i % COLORS.length],
        }));
        const start = performance.now();
        const draw = (now) => {
            const t = (now - start) / 1000; let alive = false;
            g.clearRect(0, 0, w, h);
            for (const p of pieces) {
                const a = t - p.born; if (a < 0) { alive = true; continue; }
                const drag = (1 - Math.exp(-1.6 * a)) / 1.6;      // air resistance: quick out, slow drift
                const y = p.y + p.vy * drag + 330 * a * a; const life = 1 - Math.max(0, a - 1.5) / 0.7;
                if (life <= 0 || y > h + 20) continue;
                alive = true;
                g.save(); g.globalAlpha = life; g.translate(p.x + p.vx * drag, y); g.rotate(p.turn + p.spin * a); g.scale(1, Math.cos(p.flip * a));
                g.fillStyle = p.color; g.fillRect(-p.size / 2, -p.size / 2, p.size, p.size); g.restore();
            }
            if (alive) frame = requestAnimationFrame(draw); else on.value = false;
        };
        frame = requestAnimationFrame(draw);
    });
}
onBeforeUnmount(() => cancelAnimationFrame(frame));
defineExpose({ fire });
</script>

<template>
    <Teleport to="body"><canvas v-if="on" ref="canvas" data-burst class="pointer-events-none fixed inset-0 z-[90] h-full w-full" aria-hidden="true"></canvas></Teleport>
</template>
