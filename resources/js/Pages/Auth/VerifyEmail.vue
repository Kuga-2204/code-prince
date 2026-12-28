<script setup>
import { computed } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { route } from '@/route';

const props = defineProps({ status: String });

const form = useForm({});
const submit = () => form.post(route('verification.send'));
const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <GuestLayout>
        <Head title="Verify email" />

        <h1 class="page-title">Verify your email</h1>
        <p class="mt-2 text-muted">Open the link we sent to your email address. If it has not arrived, check your spam folder or send it again.</p>

        <p v-if="verificationLinkSent" role="status" class="mt-5 rounded-lg bg-ok/10 px-3 py-2 text-sm text-ok">A new link is on its way.</p>

        <form class="mt-8 flex items-center gap-3" @submit.prevent="submit">
            <PrimaryButton :disabled="form.processing">Send it again</PrimaryButton>
            <Link :href="route('logout')" method="post" as="button" type="button" class="btn-ghost">Log out</Link>
        </form>
    </GuestLayout>
</template>
