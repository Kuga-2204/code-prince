<script setup>
import { onBeforeUnmount, ref } from 'vue';

/**
 * The mascot. show('happy' | 'sad', text) brings him up from behind the bottom edge of the nearest
 * positioned parent; he reacts, then drops back down. He never takes clicks.
 */
const mood = ref(null);
const text = ref('');
const leaving = ref(false);
const turn = ref(0);         // changes key, so a new result restarts the act
let timers = [];

function hide() { timers.forEach(clearTimeout); timers = []; mood.value = null; }
function show(next, words) {
    hide();
    mood.value = next; text.value = words; leaving.value = false; turn.value++;
    timers = [setTimeout(() => (leaving.value = true), 5600), setTimeout(hide, 6100)];
}
onBeforeUnmount(hide);
defineExpose({ show, hide });
</script>

<template>
    <div v-if="mood" :key="turn" class="stage" :class="[mood, leaving && 'leaving']" aria-hidden="true">
        <p class="bubble">{{ text }}</p>
        <svg viewBox="0 0 160 220" width="140" height="192" class="prince">
            <ellipse class="shadow" cx="80" cy="215" rx="34" ry="5" fill="#0a1232" opacity=".22" />
            <g class="hop"><g transform="translate(80 214) scale(.86) translate(-80 -214)">
                <!-- cape -->
                <path class="cape" d="M58 132Q40 168 46 196q34 12 68 0 6-28-12-64z" fill="#f2c500" /><path class="cape" d="M66 136q-14 34-10 63 12 4 24 4z" fill="#c99f00" opacity=".55" />
                <!-- legs -->
                <g class="leg l"><path d="M70 176v28" stroke="#161a2e" stroke-width="13" stroke-linecap="round" /><path d="M58 213q0-10 12-10h7v10z" fill="#7a3f1d" /></g>
                <g class="leg r"><path d="M90 176v28" stroke="#161a2e" stroke-width="13" stroke-linecap="round" /><path d="M102 213q0-10-12-10h-7v10z" fill="#7a3f1d" /></g>
                <g class="torso">
                    <!-- tunic -->
                    <path d="M60 134q20-10 40 0l8 50q-28 9-56 0z" fill="#1a42be" /><path d="M60 134q8-4 14-5l-8 58q-8-1-14-3z" fill="#12308f" />
                    <path d="M52 180q28 9 56 0l1 7q-29 9-58 0z" fill="#ffd91a" /><path d="M80 130v52" stroke="#ffd91a" stroke-width="3" /><circle cx="80" cy="146" r="2.6" fill="#fff" /><circle cx="80" cy="158" r="2.6" fill="#fff" />
                    <path d="M55 164q25 7 50 0" stroke="#ffd91a" stroke-width="4" fill="none" />
                    <!-- arms -->
                    <g class="arm l"><path d="M62 140L46 166" stroke="#1a42be" stroke-width="13" stroke-linecap="round" /><path d="M46 166l-3 5" stroke="#ffd91a" stroke-width="13" /><circle cx="41" cy="175" r="7.5" fill="#b87446" /></g>
                    <g class="arm r"><path d="M98 140l16 26" stroke="#2450d2" stroke-width="13" stroke-linecap="round" /><path d="M114 166l3 5" stroke="#ffd91a" stroke-width="13" /><circle cx="119" cy="175" r="7.5" fill="#b87446" /></g>
                    <!-- head -->
                    <g transform="translate(80 130) scale(1.42) translate(-80 -126)"><g class="head">
                        <rect x="73" y="120" width="14" height="14" rx="5" fill="#9b5d35" />
                        <circle cx="43" cy="94" r="7" fill="#a9683c" /><circle cx="117" cy="94" r="7" fill="#a9683c" />
                        <path d="M44 84q0-36 36-36t36 36v8q0 36-36 36T44 92z" fill="#c07d4d" />
                        <path d="M42 90q-4-46 38-46t38 46q-6-4-8-16-14 2-26-8-12 12-34 8-2 12-8 16z" fill="#1c1a24" />
                        <g v-if="mood === 'happy'">
                            <path d="M56 92q7-9 14 0M90 92q7-9 14 0" stroke="#1c1a24" stroke-width="4" fill="none" stroke-linecap="round" />
                            <path d="M66 103h28q-1 17-14 17t-14-17z" fill="#6b1420" /><path d="M71 115q9-6 18 0-4 5-9 5t-9-5z" fill="#ff8f8f" /><path d="M68 103h24v4H68z" fill="#fff" />
                            <g fill="#e08457" opacity=".75"><ellipse cx="54" cy="104" rx="6" ry="4" /><ellipse cx="106" cy="104" rx="6" ry="4" /></g>
                        </g>
                        <g v-else>
                            <path d="M52 81l13-6M108 81l-13-6" stroke="#1c1a24" stroke-width="4" stroke-linecap="round" />
                            <g class="blink"><ellipse cx="63" cy="94" rx="8.5" ry="9.5" fill="#fff" /><ellipse cx="97" cy="94" rx="8.5" ry="9.5" fill="#fff" /><circle cx="64" cy="96.5" r="6" fill="#1c1a24" /><circle cx="96" cy="96.5" r="6" fill="#1c1a24" /><circle cx="66" cy="94" r="2.2" fill="#fff" /><circle cx="98" cy="94" r="2.2" fill="#fff" /><circle cx="62" cy="99" r="1.1" fill="#fff" /><circle cx="94" cy="99" r="1.1" fill="#fff" /></g>
                            <path class="lip" d="M70 116q10-10 20 0" stroke="#6b1420" stroke-width="4" fill="none" stroke-linecap="round" />
                            <path class="tear" d="M104 101q6 8 0 11-6-3 0-11z" fill="#7cc4ff" /><path class="tear two" d="M56 101q6 8 0 11-6-3 0-11z" fill="#7cc4ff" />
                        </g>
                        <g class="crown">
                            <path d="M52 54l-7-28 17 12 18-22 18 22 17-12-7 28q-28-9-56 0z" fill="#ffd91a" /><path d="M52 54l-7-28 17 12-4 14z" fill="#e0b400" />
                            <path d="M52 54q28-9 56 0l-1 7q-27-8-54 0z" fill="#e0b400" /><circle cx="45" cy="25" r="4" fill="#fff3a6" /><circle cx="80" cy="15" r="4.500" fill="#fff3a6" /><circle cx="115" cy="25" r="4" fill="#fff3a6" /><path d="M80 34l5 6-5 6-5-6z" fill="#1a42be" />
                        </g>
                    </g></g>
                </g>
            </g></g>
        </svg>
    </div>
</template>

<style scoped>
.stage { position: absolute; right: 1rem; bottom: 0; z-index: 15; display: flex; align-items: flex-end; height: 17rem; pointer-events: none; overflow: hidden; contain: layout paint; }      /* contain: his redraws never touch the editor around him */
.prince { display: block; flex: none; overflow: visible; margin-bottom: -3px; will-change: transform; animation: come-up 0.5s cubic-bezier(0.25, 1.35, 0.45, 1) backwards; }
.bubble { position: relative; max-width: 11.5rem; margin: 0 0.35rem 6.2rem 0; padding: 0.55rem 0.85rem; border-radius: 12px; background: rgb(var(--fg)); color: rgb(var(--bg-app)); font-size: 0.9375rem; font-weight: 500; line-height: 1.3; animation: speak 0.3s 0.55s cubic-bezier(0.3, 1.5, 0.5, 1) backwards; transform-origin: 100% 80%; }
.bubble::after { content: ''; position: absolute; right: -7px; bottom: 12px; border: 7px solid transparent; border-right: 0; border-left-color: rgb(var(--fg)); }
.leaving .prince { animation: go-down 0.45s cubic-bezier(0.6, 0, 0.9, 0.4) forwards; }
.leaving .bubble { opacity: 0; transition: opacity 0.15s; }
@keyframes come-up { from { transform: translateY(105%); } }
@keyframes go-down { to { transform: translateY(110%); } }
@keyframes speak { from { opacity: 0; transform: scale(0.6); } }

.arm.l { transform-origin: 62px 140px; } .arm.r { transform-origin: 98px 140px; }
.leg.l { transform-origin: 70px 176px; } .leg.r { transform-origin: 90px 176px; }
.head { transform-origin: 80px 126px; } .crown { transform-origin: 104px 56px; }
.hop, .shadow { transform-origin: 80px 214px; } .torso { transform-origin: 80px 184px; } .cape { transform-origin: 80px 134px; } .blink { transform-origin: 80px 95px; }

/* ---- happy: five jumps, arms up, the crown always landing a beat late, then a wave ---- */
.happy .arm.l { transform: rotate(96deg); animation: cheer-l 0.62s 0.4s ease-in-out 5 alternate; }
.happy .arm.r { transform: rotate(-96deg); animation: cheer-r 0.62s 0.4s ease-in-out 5 alternate, wave 0.34s 3.6s ease-in-out 5 alternate; }
.happy .hop { animation: hop 0.62s 0.4s 5; }
.happy .shadow { animation: shrink 0.62s 0.4s 5; }
.happy .leg.l { animation: kick-l 0.62s 0.4s 5; } .happy .leg.r { animation: kick-r 0.62s 0.4s 5; }
.happy .crown { animation: toss 0.62s 0.46s 5; }
.happy .cape { animation: flap 0.62s 0.4s 5; }
.happy .head { animation: bob 0.62s 0.4s ease-in-out 5 alternate; }
@keyframes hop { 0%, 100% { transform: scale(1.07, 0.9); } 18% { transform: none; } 50% { transform: translateY(-30px) scale(0.97, 1.04); } 84% { transform: none; } }
@keyframes shrink { 0%, 100% { transform: scale(1.1); } 50% { transform: scale(0.55); } }
@keyframes kick-l { 50% { transform: rotate(24deg); } }
@keyframes kick-r { 50% { transform: rotate(-24deg); } }
@keyframes toss { 0%, 25%, 100% { transform: none; } 62% { transform: translateY(-13px) rotate(9deg); } }
@keyframes flap { 50% { transform: scale(1.22, 0.86); } }
@keyframes bob { from { transform: rotate(-6deg); } to { transform: rotate(6deg); } }
@keyframes cheer-l { from { transform: rotate(72deg); } to { transform: rotate(104deg); } }
@keyframes cheer-r { from { transform: rotate(-72deg); } to { transform: rotate(-104deg); } }
@keyframes wave { from { transform: rotate(-78deg); } to { transform: rotate(-106deg); } }

/* ---- sad: the shoulders drop, the crown slips over one ear, a sigh, a foot scuffing the ground ---- */
.sad .torso { transform: translateY(5px) scaleY(0.96); animation: slump 0.8s 0.6s ease-out backwards, sigh 2.2s 1.5s ease-in-out 2; }
.sad .head { transform: translateY(7px) rotate(-7deg); animation: droop 0.9s 0.6s ease-out backwards, shake 0.5s 2.1s ease-in-out 3; }
.sad .crown { transform: translate(8px, 7px) rotate(24deg); animation: slip 0.6s 1.25s cubic-bezier(0.4, 0, 0.4, 1.6) backwards; }
.sad .arm.l { transform: rotate(-20deg); animation: hang 0.8s 0.6s ease-out backwards; }
.sad .arm.r { transform: rotate(20deg); animation: hang 0.8s 0.6s ease-out backwards; }
.sad .leg.r { animation: scuff 1.1s 3.2s ease-in-out 2; }
.sad .cape { transform: scaleX(0.9); }
.sad .blink { animation: blink 0.22s 2.8s 2 alternate; }
.sad .tear { opacity: 0; animation: fall 1.5s 1.7s ease-in 3; } .sad .tear.two { animation-delay: 2.5s; animation-iteration-count: 2; }
@keyframes slump { from { transform: none; } }
@keyframes droop { from { transform: none; } }
@keyframes slip { from { transform: none; } }
@keyframes hang { from { transform: none; } }
@keyframes sigh { 35% { transform: translateY(0) scaleY(1.02); } 70% { transform: translateY(8px) scaleY(0.93); } }
@keyframes shake { 25% { transform: translateY(7px) rotate(-1deg); } 75% { transform: translateY(7px) rotate(-13deg); } }
@keyframes scuff { 40% { transform: rotate(-20deg); } 70% { transform: rotate(6deg); } }
@keyframes blink { to { transform: scaleY(0.1); } }
@keyframes fall { 0% { opacity: 0; transform: translateY(-3px) scale(0.6); } 20% { opacity: 1; transform: none; } 80% { opacity: 1; } 100% { opacity: 0; transform: translateY(34px); } }

@media (max-width: 639px) { .stage { right: 0.25rem; } .prince { width: 118px; height: 162px; } .bubble { margin-bottom: 5.2rem; } }
</style>
