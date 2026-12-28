<template>
    <svg viewBox="0 0 32 32" width="30" height="30" fill="none" class="shrink-0" aria-hidden="true">
        <circle class="disc" cx="16" cy="16" r="15" fill="rgb(var(--ok))" />
        <path class="tick" d="m9.5 16.5 4.5 4.5 9-10" pathLength="1" stroke="rgb(var(--bg-layer1))" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
</template>

<style scoped>
.disc { transform-origin: center; animation: pop 0.45s cubic-bezier(0.3, 1.7, 0.5, 1) backwards; }
.tick { stroke-dasharray: 1; animation: draw 0.35s 0.25s ease-out backwards; }
@keyframes pop { from { transform: scale(0); } }
@keyframes draw { from { stroke-dashoffset: 1; } }
</style>
