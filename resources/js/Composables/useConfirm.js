import { reactive } from 'vue';

export const confirmState = reactive({ open: false, title: '', text: '', action: 'Continue', danger: false });
let settle;

/** Ask before a consequential action: `if (await ask({ title, text, action })) ...` */
export function ask({ title, text = '', action = 'Continue', danger = false }) {
    settle?.(false);
    Object.assign(confirmState, { open: true, title, text, action, danger });
    return new Promise((resolve) => (settle = resolve));
}

export function answer(yes) {
    confirmState.open = false;
    settle?.(yes);
    settle = null;
}
