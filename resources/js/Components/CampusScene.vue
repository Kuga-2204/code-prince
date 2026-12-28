<script setup>
/**
 * The college's main block at dusk, drawn from the campus photo: four-storey corridors either side,
 * yellow panels on the centre block, the porch, the palms and the painted kerb.
 * Shown on the crest-blue hero and beside the login form.
 */
// Fixed "random" pattern, so the same rooms are lit on every visit.
const lit = (n) => (n * 7919 + 13) % 11 < 4;
const delay = (n) => ({ animationDelay: `${500 + ((n * 37) % 23) * 90}ms` });

const FLOORS = [176, 234, 292, 350];
const rooms = [];
let n = 0;
for (const x0 of [-344, 1160]) {
    for (const y of FLOORS) for (let i = 0; i < 13; i++) rooms.push({ x: x0 + i * 60, y, n: n++ });
}
const flats = [];
for (const x0 of [452, 912]) {
    for (const y of FLOORS) for (const dx of [0, 84, 168]) flats.push({ x: x0 + dx, y: y + 4, n: n++ });
}
const palms = [[330, 1], [392, 0.72], [1262, 1.06], [1338, 0.7], [-60, 0.9], [1660, 0.92]];
const STARS = [[1000, -60, 1.6], [1100, -210, 1.6], [1240, -120, 2.2], [1370, -30, 1.6], [1480, -180, 2], [1570, -80, 1.6], [900, -300, 1.6], [1180, -330, 2], [1430, -290, 1.6]];
const FRONDS = ['M0 0C-14-26-44-34-70-14-46-20-22-12 0 0', 'M0 0C14-26 44-34 70-14 46-20 22-12 0 0', 'M0 0C-30-10-58 4-66 34-50 12-24 2 0 0',
    'M0 0C30-10 58 4 66 34 50 12 24 2 0 0', 'M0 0C-12-34-34-52-54-50-32-40-14-20 0 0', 'M0 0C12-34 34-52 54-50 32-40 14-20 0 0', 'M0 0C-8 14-22 28-30 50-10 34-2 16 0 0', 'M0 0C8 14 22 28 30 50 10 34 2 16 0 0'];
</script>

<template>
    <svg viewBox="0 0 1600 560" preserveAspectRatio="xMidYMax slice" overflow="visible" aria-hidden="true" class="block w-full">
        <defs>
            <linearGradient id="wall" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#c3d0f6" /><stop offset="1" stop-color="#93a7e3" /></linearGradient>
            <linearGradient id="face" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e6ecfd" /><stop offset="1" stop-color="#b4c3f0" /></linearGradient>
            <linearGradient id="spill" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffd91a" stop-opacity=".5" /><stop offset="1" stop-color="#ffd91a" stop-opacity="0" /></linearGradient>
            <linearGradient id="beam"><stop offset="0" stop-color="#fff3a6" stop-opacity=".55" /><stop offset="1" stop-color="#fff3a6" stop-opacity="0" /></linearGradient>
        </defs>

        <!-- sky -->
        <g fill="#fff"><circle v-for="[x, y, r] in STARS" :key="x" :cx="x" :cy="y" :r="r" opacity=".7" /></g>
        <g class="cloud" fill="#5f86e6" opacity=".38"><path d="M1040 34q8-30 42-28 16-30 54-20 34-18 56 12 40-4 46 36z" /><path d="M250 74q6-24 34-22 14-24 44-16 28-14 44 10 32-4 38 28z" /></g>
        <g class="cloud slow" fill="#7ea0f2" opacity=".28"><path d="M560 20q6-20 30-18 12-20 38-14 24-12 40 8 28-2 32 24z" /><path d="M1390 88q6-20 30-18 12-20 38-14 24-12 40 8 28-2 32 24z" /></g>

        <!-- trees behind -->
        <path d="M-400 400q60-70 130-40 40-60 110-20 70-60 150 0 60-40 110 10l0 90h-500zM1500 360q50-60 120-20 60-60 130-10 80-50 150 30 60-10 100 40v80h-500z" fill="#0c2370" />

        <!-- corridors -->
        <g v-for="x in [-400, 1144]" :key="x">
            <rect :x="x" y="150" width="856" height="270" fill="#16307f" />
            <rect :x="x" y="142" width="856" height="22" fill="url(#face)" />
        </g>
        <g v-for="r in rooms" :key="r.n">
            <rect :x="r.x" :y="r.y" width="34" height="30" fill="#0e2468" />
            <rect v-if="lit(r.n)" class="glow" :style="delay(r.n)" :x="r.x" :y="r.y" width="34" height="30" fill="#ffd91a" />
            <rect :x="r.x + 44" :y="r.y - 12" width="6" height="58" fill="#8fa3e0" />
        </g>
        <template v-for="x in [-400, 1144]" :key="x">
            <g v-for="y in FLOORS" :key="y">
                <rect :x="x" :y="y + 30" width="856" height="26" fill="url(#wall)" /><rect :x="x" :y="y + 30" width="856" height="3" fill="#e6ecfd" />
            </g>
        </template>

        <!-- centre block -->
        <rect x="426" y="128" width="748" height="294" fill="url(#face)" />
        <rect x="426" y="128" width="748" height="34" fill="#f3e58a" />
        <rect x="426" y="128" width="14" height="294" fill="#8fa3e0" opacity=".55" />
        <g v-for="x in [532, 992]" :key="x">
            <rect v-for="y in FLOORS" :key="y" :x="x" :y="y + 32" width="42" height="26" fill="#f2c500" />
        </g>
        <g v-for="w in flats" :key="w.n">
            <rect :x="w.x" :y="w.y" width="34" height="28" fill="#17307f" />
            <rect v-if="lit(w.n)" class="glow" :style="delay(w.n)" :x="w.x" :y="w.y" width="34" height="28" fill="#ffd91a" />
            <path :d="`M${w.x + 17} ${w.y}v28`" stroke="#b4c3f0" stroke-width="3" />
        </g>

        <!-- tower -->
        <rect x="694" y="86" width="212" height="40" fill="#b4c3f0" /><rect x="694" y="86" width="212" height="6" fill="#e6ecfd" /><rect x="762" y="100" width="34" height="18" fill="#17307f" />
        <rect x="684" y="120" width="232" height="200" fill="#dfe6fc" />
        <rect v-for="y in [120, 196, 272]" :key="y" x="676" :y="y" width="248" height="18" fill="#f2c500" />
        <g v-for="(y, k) in [148, 222]" :key="y">
            <rect x="694" :y="y" width="212" height="38" fill="#0e2468" />
            <rect v-for="i in 6" :key="i" class="glow" :style="delay(i * 5 + k)" :x="697 + (i - 1) * 35" :y="y + 3" width="30" height="32" fill="#ffd91a" :opacity="(i + k) % 3 ? 1 : 0" />
        </g>

        <!-- ground -->
        <rect x="-400" y="420" width="2400" height="180" fill="#0b1e60" />
        <path d="M-400 420q30-22 70-14 40-18 80-2 50-20 100 0 60-18 110 2 50-18 100 0 40-14 80-2 50-16 90 2 40-12 80 2 30-10 60 12zM1174 420q30-20 70-10 50-20 100 0 50-18 100 0 60-18 120 2 50-18 110 0 60-16 120 0 50-14 106 8z" fill="#123a63" />
        <path d="M640 448h320l150 120H490z" fill="#1a3a96" /><path d="M668 448h264l70 90H598z" fill="url(#spill)" />
        <g v-for="s in [[-400, 1000], [960, 1040]]" :key="s[0]">
            <path :d="`M${s[0]} 452h${s[1]}`" stroke="#07143f" stroke-width="9" /><path :d="`M${s[0]} 452h${s[1]}`" stroke="#ffd91a" stroke-width="9" stroke-dasharray="26 26" />
        </g>

        <!-- road, and the college bus on its evening run -->
        <rect x="-400" y="506" width="2400" height="94" fill="#071649" /><path d="M-400 548h2400" stroke="#3a56b4" stroke-width="3" stroke-dasharray="46 34" />

        <!-- porch -->
        <rect x="652" y="322" width="296" height="126" fill="#0e2468" />
        <rect x="712" y="342" width="176" height="106" fill="#ffd91a" /><rect x="712" y="342" width="176" height="18" fill="#c99f00" />
        <path d="M770 360v88M830 360v88M712 392h176" stroke="#0e2468" stroke-width="5" />
        <path d="M676 288h248l34 24H642z" fill="#6f84c9" /><rect x="636" y="308" width="328" height="24" fill="#eef2ff" /><rect x="636" y="326" width="328" height="6" fill="#93a7e3" />
        <g v-for="x in [656, 686, 896, 926]" :key="x"><rect :x="x" y="332" width="18" height="120" fill="#e6ecfd" /><rect :x="x" y="332" width="6" height="120" fill="#93a7e3" /></g>

        <!-- palms -->
        <g v-for="[x, s] in palms" :key="x" :transform="`translate(${x} ${436 - 168 * s}) scale(${s})`">
            <path d="M-4 0C-8 60-8 120-10 170H8C6 120 6 60 4 0z" fill="#07143f" /><path v-for="d in FRONDS" :key="d" :d="d" fill="#07143f" />
        </g>
        <g class="bus">
            <path d="M196 528l210 8v26H196z" fill="url(#beam)" />
            <rect x="0" y="466" width="200" height="72" rx="9" fill="#ffd91a" /><rect x="0" y="514" width="200" height="7" fill="#102a80" /><path d="M8 466h184" stroke="#fff3a6" stroke-width="3" />
            <rect v-for="i in 5" :key="i" :x="10 + (i - 1) * 31" y="478" width="25" height="26" rx="2" fill="#fff8d2" /><rect x="167" y="478" width="27" height="42" rx="2" fill="#17307f" />
            <rect x="194" y="522" width="8" height="8" rx="2" fill="#fff" />
            <g v-for="x in [42, 156]" :key="x"><circle :cx="x" cy="540" r="15" fill="#040b26" /><circle :cx="x" cy="540" r="6" fill="#93a7e3" /></g>
        </g>
    </svg>
</template>

<style scoped>
.bus { transform: translateX(1080px); }      /* parked, when motion is reduced */
@media (prefers-reduced-motion: no-preference) {
    .glow { animation: lights-on 0.5s steps(3) backwards; }
    .cloud { animation: drift 90s linear infinite alternate; }
    .cloud.slow { animation-duration: 140s; animation-direction: alternate-reverse; }
    .bus { transform: translateX(-900px); animation: drive 11s cubic-bezier(0.35, 0, 0.6, 1) 1.6s 3; }
    @keyframes drift { from { transform: translateX(-70px); } to { transform: translateX(110px); } }
    @keyframes drive { from { transform: translateX(-660px); } to { transform: translateX(2300px); } }
    @keyframes lights-on { from { fill: #0e2468; } }
}
</style>
