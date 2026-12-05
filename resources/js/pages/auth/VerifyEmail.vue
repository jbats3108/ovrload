<script setup lang="ts">
import AuthSubmitButton from '@/components/AuthSubmitButton.vue';
import TextLink from '@/components/TextLink.vue';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { logout } from '@/routes';
import { send as verificationSend } from '@/routes/verification';

defineProps<{
    status?: string;
}>();

const form = useForm({});

const submit = () => {
    form.post(verificationSend.url());
};
</script>

<template>
    <AuthLayout title="Verify email" description="Please verify your email address by clicking on the link we just emailed to you.">
        <Head title="Email verification" />

        <div v-if="status === 'verification-link-sent'" class="mb-4 text-center text-sm font-medium text-primary">
            A new verification link has been sent to the email address you provided during registration.
        </div>

        <form @submit.prevent="submit" class="space-y-6 text-center">
            <AuthSubmitButton :processing="form.processing" variant="secondary">Resend verification email</AuthSubmitButton>

            <TextLink :href="logout.url()" method="post" as="button" class="mx-auto block text-sm"> Log out </TextLink>
        </form>
    </AuthLayout>
</template>
