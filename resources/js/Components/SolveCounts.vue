<script setup>
defineProps({ row: Object });
</script>

<template>
    <td v-for="[k, cls] in [['easy', 'text-easy'], ['medium', 'text-medium'], ['hard', 'text-hard']]" :key="k"
        class="td text-right tabular-nums" :class="row[k] ? cls : 'text-faint'">{{ row[k] }}</td>
    <td class="td text-right font-semibold tabular-nums">{{ row.total }}</td>
</template>
