<script setup>
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from '@/route';

defineProps({ status: String });

const form = useForm({ email: '' });
const submit = () => form.post(route('password.email'));
</script>

<template>
    <GuestLayout>
        <Head title="Reset password" />

        <h1 class="page-title">Reset your password</h1>
        <p class="mt-2 text-muted">Enter your account email and we will send you a link to choose a new password.</p>

        <p v-if="status" role="status" class="mt-5 rounded-lg bg-ok/10 px-3 py-2 text-sm text-ok">{{ status }}</p>

        <form class="mt-8 space-y-5" @submit.prevent="submit">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" v-model="form.email" required autofocus autocomplete="username" />
                <InputError :message="form.errors.email" />
            </div>
            <PrimaryButton class="w-full" :disabled="form.processing">Send reset link</PrimaryButton>
        </form>
        <Link :href="route('login')" class="link mt-6 inline-block text-sm">Back to log in</Link>
    </GuestLayout>
</template>
