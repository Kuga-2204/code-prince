<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

// Built on <dialog>: the browser handles focus trapping, stacking and Escape.
const props = defineProps({
    show: Boolean,
    maxWidth: { type: String, default: '2xl' },
    label: String,
});
const emit = defineEmits(['close']);

const el = ref(null);
const sync = () => {
    if (props.show && !el.value.open) el.value.showModal();
    else if (!props.show && el.value.open) el.value.close();
    document.body.style.overflow = document.querySelector('dialog[open]') ? 'hidden' : '';
};
onMounted(sync);
watch(() => props.show, sync, { flush: 'post' });
onBeforeUnmount(() => { el.value?.close(); document.body.style.overflow = document.querySelector('dialog[open]') ? 'hidden' : ''; });

const width = computed(() => ({ sm: '24rem', md: '28rem', lg: '32rem', xl: '36rem', '2xl': '42rem' }[props.maxWidth]));
</script>

<template>
    <Teleport to="body">
        <dialog ref="el" class="modal" :style="{ maxWidth: width }" :aria-label="label"
            @cancel.prevent="emit('close')" @mousedown.self="emit('close')">
            <slot v-if="show" />
        </dialog>
    </Teleport>
</template>
