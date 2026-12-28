<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from '@/route';

defineProps({
    canResetPassword: Boolean,
    status: String,
});

const form = useForm({ email: '', password: '', remember: false });

const submit = () => {
    form.post(route('login'), { onFinish: () => form.reset('password') });
};
</script>

<template>
    <GuestLayout>
        <Head title="Log in" />

        <h1 class="page-title">Log in</h1>
        <p class="mt-2 text-muted">Use the email address and password the college sent you.</p>

        <p v-if="status" role="status" class="mt-5 rounded-lg bg-ok/10 px-3 py-2 text-sm text-ok">{{ status }}</p>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" v-model="form.email" required autofocus autocomplete="username" />
                <InputError :message="form.errors.email" />
            </div>
            <div>
                <div class="flex items-baseline justify-between">
                    <InputLabel for="password" value="Password" />
                    <Link v-if="canResetPassword" :href="route('password.request')" class="link text-xs">Forgot password?</Link>
                </div>
                <TextInput id="password" type="password" v-model="form.password" required autocomplete="current-password" />
                <InputError :message="form.errors.password" />
            </div>
            <label class="flex w-fit items-center gap-2 text-sm">
                <Checkbox name="remember" v-model:checked="form.remember" /> Keep me logged in
            </label>
            <button class="btn-primary !min-h-11 w-full !text-base" :disabled="form.processing">Log in</button>
        </form>

        <p class="mt-6 text-sm text-muted">No account? Your department adds you to Code Prince; there is no sign-up.</p>
    </GuestLayout>
</template>
