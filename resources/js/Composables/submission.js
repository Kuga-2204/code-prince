export const LANGUAGES = { 71: 'Python 3', 62: 'Java', 54: 'C++', 50: 'C', 63: 'JavaScript' };

const META = {
    right: { label: 'Accepted', cls: 'text-ok' },
    wrong: { label: 'Wrong answer', cls: 'text-danger' },
    error: { label: 'Runtime or compile error', cls: 'text-danger' },
    tle: { label: 'Time limit exceeded', cls: 'text-medium' },
    mle: { label: 'Memory limit exceeded', cls: 'text-medium' },
    queued: { label: 'In the queue', cls: 'text-info' },
    processing: { label: 'Being judged', cls: 'text-info' },
};

export const statusMeta = (s) => META[s] ?? { label: s, cls: 'text-muted' };
export const isPending = (s) => s === 'queued' || s === 'processing';

export function timeAgo(iso) {
    const secs = Math.max(0, (Date.now() - new Date(iso).getTime()) / 1000);
    if (secs < 60) return 'just now';
    const units = [[60, 'minute'], [3600, 'hour'], [86400, 'day'], [2592000, 'month']];
    let label = 'minute', div = 60;
    for (const [d, l] of units) { if (secs >= d) { div = d; label = l; } }
    const n = Math.floor(secs / div);
    return `${n} ${label}${n > 1 ? 's' : ''} ago`;
}
