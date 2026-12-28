import { onBeforeUnmount, onMounted, ref, watch } from 'vue';

export const calm = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * v-inview: holds every CSS animation inside the element until it is scrolled into view.
 * Elements already on screen are left alone, so nothing waits that can be seen.
 */
export const inview = {
    mounted(el) {
        if (calm() || el.getBoundingClientRect().top < window.innerHeight * 0.9) return;
        el.classList.add('hold');
        el._io = new IntersectionObserver(([e]) => {
            if (!e.isIntersecting) return;
            el.classList.remove('hold');
            el._io.disconnect();
        }, { rootMargin: '0px 0px -15% 0px' });
        el._io.observe(el);
    },
    unmounted: (el) => el._io?.disconnect(),
};

const last = {};      // where each menu's marker was on the previous page

/** Slides a menu's [data-marker] from the previous page's item to the current one. */
export function useMarker(key, axis = 'x') {
    const nav = ref(null);
    const place = (slide) => {
        const item = nav.value?.querySelector('[aria-current="page"]');
        const marker = nav.value?.querySelector('[data-marker]');
        if (!marker) return;
        marker.hidden = !item;
        if (!item) return;
        const to = axis === 'x' ? { left: `${item.offsetLeft}px`, width: `${item.offsetWidth}px` } : { top: `${item.offsetTop}px`, height: `${item.offsetHeight}px` };
        Object.assign(marker.style, to);
        if (slide && last[key] && !calm()) marker.animate([last[key], to], { duration: 380, easing: 'cubic-bezier(.3,1.2,.4,1)' });
        if (item.offsetWidth) last[key] = to;
    };
    const again = () => place(false);
    onMounted(() => { place(true); document.fonts.ready.then(again); window.addEventListener('resize', again); });
    onBeforeUnmount(() => window.removeEventListener('resize', again));
    return nav;
}

/** Counts a figure up to its value. Text such as "1,204" or "4.1" keeps its format; anything else is shown as is. */
export function useCount(source) {
    const shown = ref(source());
    let frame;
    const run = (from) => {
        cancelAnimationFrame(frame);
        const end = source();
        const target = Number(String(end).replace(/,/g, ''));
        if (calm() || !Number.isFinite(target) || target === from) { shown.value = end; return; }
        const digits = String(end).split('.')[1]?.length ?? 0;
        const start = performance.now();
        const tick = (now) => {
            const t = Math.min(1, (now - start) / 700);
            const v = from + (target - from) * (1 - (1 - t) ** 4);
            shown.value = t === 1 ? end : v.toLocaleString('en-IN', { minimumFractionDigits: digits, maximumFractionDigits: digits });
            if (t < 1) frame = requestAnimationFrame(tick);
        };
        frame = requestAnimationFrame(tick);
    };
    onMounted(() => run(0));
    watch(source, (_, old) => run(Number(String(old).replace(/,/g, '')) || 0));
    onBeforeUnmount(() => cancelAnimationFrame(frame));
    return shown;
}
