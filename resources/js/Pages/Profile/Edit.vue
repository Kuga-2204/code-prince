<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head } from '@inertiajs/vue3';

defineProps({ mustVerifyEmail: Boolean, status: String });
const row = 'grid gap-x-12 gap-y-5 border-t border-line py-8 md:grid-cols-[18rem_1fr]';
</script>

<template>
    <Head title="Profile" />
    <AppLayout>
        <div class="max-w-4xl">
            <h1 class="page-title mb-8">Profile and password</h1>
            <UpdateProfileInformationForm :class="row" :must-verify-email="mustVerifyEmail" :status="status" />
            <UpdatePasswordForm :class="row" />
            <DeleteUserForm :class="row" />
        </div>
    </AppLayout>
</template>
