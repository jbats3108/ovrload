<script setup lang="ts">
/**
 * Routine summary — read-only view of a routine's blocks (`routines.show`).
 * The editor (`routines/Edit`) is one tap away via the Edit button.
 */
import AppLayout from '@/layouts/AppLayout.vue';
import RoutineSummaryView from '@/routines/components/RoutineSummaryView.vue';
import type { RoutineSummary } from '@/routines/types';
import { Head } from '@inertiajs/vue3';

const { routine } = defineProps<{ routine: RoutineSummary }>();
</script>

<template>
    <Head :title="routine.name" />

    <AppLayout
        :breadcrumbs="[
            { title: 'Dashboard', href: '/dashboard' },
            { title: routine.name, href: '#' },
        ]"
    >
        <div class="flex flex-1 flex-col p-4 text-foreground">
            <RoutineSummaryView :routine="routine" />
        </div>
    </AppLayout>
</template>
