<script setup>
defineProps({ row: Object, compact: Boolean });   // compact: total only on phones
</script>

<template>
    <td v-for="[k, cls] in [['easy', 'text-easy'], ['medium', 'text-medium'], ['hard', 'text-hard']]" :key="k"
        class="td text-right tabular-nums" :data-l="k[0].toUpperCase() + k.slice(1)" :class="[row[k] ? cls : 'text-faint', compact && 'hidden sm:table-cell']">{{ row[k] }}</td>
    <td class="td text-right font-semibold tabular-nums" data-l="Total">{{ row.total }}</td>
</template>
