<script setup>
import { onBeforeUnmount } from 'vue';
import Modal from './Modal.vue';
import { answer, confirmState as s } from '@/Composables/useConfirm';

onBeforeUnmount(() => answer(false));
</script>

<template>
    <Modal :show="s.open" max-width="md" :label="s.title" @close="answer(false)">
        <div class="p-6">
            <h2 class="section-title">{{ s.title }}</h2>
            <p v-if="s.text" class="mt-2 text-muted">{{ s.text }}</p>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="btn-ghost" @click="answer(false)">Cancel</button>
                <button type="button" :class="s.danger ? 'btn-danger-fill' : 'btn-primary'" @click="answer(true)">{{ s.action }}</button>
            </div>
        </div>
    </Modal>
</template>
