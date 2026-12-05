<script setup lang="ts">
import AuthSubmitButton from '@/components/AuthSubmitButton.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/AuthLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { confirm as passwordConfirm } from '@/routes/password';

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(passwordConfirm.url(), {
        onFinish: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <AuthLayout title="Confirm your password" description="This is a secure area of the application. Please confirm your password before continuing.">
        <Head title="Confirm password" />

        <form @submit.prevent="submit">
            <div class="space-y-6">
                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <PasswordInput
                        id="password"
                        class="mt-1 block w-full"
                        v-model="form.password"
                        required
                        autocomplete="current-password"
                        autofocus
                    />

                    <InputError :message="form.errors.password" />
                </div>

                <AuthSubmitButton :processing="form.processing">Confirm Password</AuthSubmitButton>
            </div>
        </form>
    </AuthLayout>
</template>
