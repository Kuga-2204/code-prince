<script setup>
import { Link } from '@inertiajs/vue3';
import Icon from './Icon.vue';

defineProps({ meta: { type: Object, required: true } });
</script>

<template>
    <nav v-if="meta.last_page > 1" class="mt-3 flex items-center justify-between text-sm text-muted" aria-label="Pages">
        <span class="tabular-nums">{{ meta.from }} to {{ meta.to }} of {{ meta.total }}</span>
        <div class="flex items-center gap-2">
            <component :is="meta.prev_page_url ? Link : 'span'" :href="meta.prev_page_url" preserve-scroll
                class="btn-secondary btn-sm" :class="{ 'pointer-events-none opacity-40': !meta.prev_page_url }">
                <Icon name="chevron-left" :size="15" /> Previous
            </component>
            <component :is="meta.next_page_url ? Link : 'span'" :href="meta.next_page_url" preserve-scroll
                class="btn-secondary btn-sm" :class="{ 'pointer-events-none opacity-40': !meta.next_page_url }">
                Next <Icon name="chevron-right" :size="15" />
            </component>
        </div>
    </nav>
</template>
