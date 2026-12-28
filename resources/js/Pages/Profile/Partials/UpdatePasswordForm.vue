<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { route } from '@/route';

const passwordInput = ref(null);
const currentPasswordInput = ref(null);

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <div>
            <h2 class="section-title">Password</h2>
            <p class="mt-1 text-sm text-muted">If you are still using the temporary password from your welcome email, change it here.</p>
        </div>

        <form class="max-w-md space-y-5" @submit.prevent="updatePassword">
            <div>
                <InputLabel for="current_password" value="Current password" />
                <TextInput id="current_password" ref="currentPasswordInput" v-model="form.current_password" type="password" autocomplete="current-password" />
                <InputError :message="form.errors.current_password" />
            </div>
            <div>
                <InputLabel for="password" value="New password" />
                <TextInput id="password" ref="passwordInput" v-model="form.password" type="password" autocomplete="new-password" />
                <InputError :message="form.errors.password" />
            </div>
            <div>
                <InputLabel for="password_confirmation" value="New password again" />
                <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password" autocomplete="new-password" />
                <InputError :message="form.errors.password_confirmation" />
            </div>
            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Change password</PrimaryButton>
                <p v-if="form.recentlySuccessful" role="status" class="text-sm text-ok">Saved</p>
            </div>
        </form>
    </section>
</template>
