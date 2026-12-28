<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { route } from '@/route';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
});

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name,
    email: user.email,
});
</script>

<template>
    <section>
        <h2 class="section-title">Your details</h2>

        <form class="max-w-md space-y-5" @submit.prevent="form.patch(route('profile.update'))">
            <div>
                <InputLabel for="name" value="Name" />
                <TextInput id="name" type="text" v-model="form.name" required autocomplete="name" />
                <InputError :message="form.errors.name" />
            </div>
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" v-model="form.email" required autocomplete="username" />
                <InputError :message="form.errors.email" />
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null" class="text-sm">
                <p>Your email address is not verified.
                    <Link :href="route('verification.send')" method="post" as="button" type="button" class="link">Send the verification email again</Link>
                </p>
                <p v-show="status === 'verification-link-sent'" class="mt-2 text-ok">A new link is on its way.</p>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing">Save details</PrimaryButton>
                <p v-if="form.recentlySuccessful" role="status" class="text-sm text-ok">Saved</p>
            </div>
        </form>
    </section>
</template>
