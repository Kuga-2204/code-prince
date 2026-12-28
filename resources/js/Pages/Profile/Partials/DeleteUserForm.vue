<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import { route } from '@/route';

const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);

const form = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => passwordInput.value.focus());
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => passwordInput.value.focus(),
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.reset();
};
</script>

<template>
    <section>
        <div>
            <h2 class="section-title">Delete account</h2>
            <p class="mt-1 text-sm text-muted">Removes your account and everything in it, including your submissions.</p>
        </div>
        <div><button type="button" class="btn-danger" @click="confirmUserDeletion">Delete my account</button></div>

        <Modal :show="confirmingUserDeletion" max-width="md" label="Delete account" @close="closeModal">
            <form class="p-6" @submit.prevent="deleteUser">
                <h2 class="section-title">Delete your account?</h2>
                <p class="mt-2 text-muted">Your submissions and progress are deleted with it. This cannot be undone.</p>
                <div class="mt-5">
                    <InputLabel for="delete_password" value="Enter your password to confirm" />
                    <TextInput id="delete_password" ref="passwordInput" v-model="form.password" type="password" autocomplete="current-password" />
                    <InputError :message="form.errors.password" />
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-ghost" @click="closeModal">Cancel</button>
                    <DangerButton :disabled="form.processing">Delete account</DangerButton>
                </div>
            </form>
        </Modal>
    </section>
</template>
