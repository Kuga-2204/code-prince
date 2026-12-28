<script setup>
import SolveCounts from './SolveCounts.vue';

// rows: ranked students; { gap: true } marks skipped ranks. meId highlights the signed-in student.
defineProps({ rows: Array, meId: Number, detail: Function });
</script>

<template>
    <div class="sheet">
        <table>
            <thead><tr>
                <th class="th w-12">Rank</th><th class="th">Student</th>
                <th class="th hidden text-right sm:table-cell">Easy</th><th class="th hidden text-right sm:table-cell">Medium</th><th class="th hidden text-right sm:table-cell">Hard</th><th class="th text-right">Total</th>
            </tr></thead>
            <tbody>
                <template v-for="(r, i) in rows" :key="i">
                    <tr v-if="r.gap" class="ruled"><td colspan="6" class="td py-1 text-faint">…</td></tr>
                    <tr v-else class="ruled" :class="r.id === meId && 'bg-sun/20'">
                        <td class="td tabular-nums text-muted">{{ r.rank }}</td>
                        <td class="td"><span class="font-medium">{{ r.name }}</span><span v-if="r.id === meId" class="text-muted"> (you)</span>
                            <p class="text-xs text-faint">{{ detail(r) }}</p>
                            <p class="text-xs text-muted sm:hidden">{{ r.easy }} easy, {{ r.medium }} medium, {{ r.hard }} hard</p></td>
                        <SolveCounts :row="r" compact />
                    </tr>
                </template>
                <tr v-if="!rows.length"><td colspan="6" class="td py-8 text-muted">No students yet.</td></tr>
            </tbody>
        </table>
    </div>
</template>
