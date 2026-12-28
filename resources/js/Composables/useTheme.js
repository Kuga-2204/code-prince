import { nextTick, ref } from 'vue';
import { calm } from './motion';

const theme = ref(typeof localStorage !== 'undefined' ? localStorage.getItem('theme') || 'light' : 'light');

export function useTheme() {
    const apply = (t) => {
        theme.value = t;
        localStorage.setItem('theme', t);
        document.documentElement.classList.toggle('dark', t === 'dark');
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: t }));
        return nextTick();
    };
    const toggle = async (event) => {
        const next = theme.value === 'dark' ? 'light' : 'dark';
        if (!document.startViewTransition || calm()) return apply(next);
        const box = event.currentTarget.getBoundingClientRect();
        const x = box.left + box.width / 2; const y = box.top + box.height / 2;
        const reach = Math.hypot(Math.max(x, innerWidth - x), Math.max(y, innerHeight - y));
        try {
            await document.startViewTransition(() => apply(next)).ready;
            document.documentElement.animate({ clipPath: [`circle(0 at ${x}px ${y}px)`, `circle(${reach}px at ${x}px ${y}px)`] },
                { duration: 520, easing: 'cubic-bezier(.4,0,.2,1)', pseudoElement: '::view-transition-new(root)' });
        } catch { /* skipped, e.g. a second click: the theme itself has still changed */ }
    };
    return { theme, toggle };
}
