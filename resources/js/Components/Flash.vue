<script setup>
import { computed, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Icon from './Icon.vue';

const page = usePage();
const visible = ref(false);
const message = computed(() => page.props.flash?.success || page.props.flash?.error || null);
const isError = computed(() => !!page.props.flash?.error);
let timer;

watch(
    () => page.props.flash,
    () => {
        if (message.value) {
            visible.value = true;
            clearTimeout(timer);
            timer = setTimeout(() => (visible.value = false), isError.value ? 10000 : 5000);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div class="pointer-events-none fixed inset-x-4 bottom-[calc(5rem+env(safe-area-inset-bottom))] md:bottom-5 z-[100] flex justify-center" role="status" aria-live="polite">
        <Transition enter-active-class="transition duration-200" enter-from-class="translate-y-2 opacity-0"
            leave-active-class="transition duration-150" leave-to-class="opacity-0">
            <div v-if="visible && message" class="pointer-events-auto flex max-w-xl items-start gap-3 rounded-lg py-3 pl-4 pr-3 text-sm text-white shadow-pop"
                :class="isError ? 'bg-[#a11a28]' : 'bg-[#1b2036] ring-1 ring-white/15'">
                <Icon :name="isError ? 'alert' : 'check'" class="mt-0.5" :class="!isError && 'text-sun'" />
                <span class="pt-px">{{ message }}</span>
                <button type="button" class="ml-1 mt-0.5 rounded-md p-0.5 text-white/70 hover:text-white" aria-label="Dismiss" @click="visible = false"><Icon name="x" :size="16" /></button>
            </div>
        </Transition>
    </div>
</template>
