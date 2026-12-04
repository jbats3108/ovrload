<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { formatDeloadSummary } from '@/routines/lib/deload';
import { formatRest } from '@/routines/lib/formatRest';
import { formatProgressionSummary } from '@/routines/lib/progression';
import {
    blockTitle,
    deloadLabel,
    dropsetLabel,
    formatKg,
    formatPrescription,
    hasDeload,
    warmUpStepLabel,
    warmUpStepLoad,
} from '@/routines/lib/routineSummary';
import type { RoutineSummary, RoutineSummaryBlock } from '@/routines/types';
import { Link } from '@inertiajs/vue3';

const { routine } = defineProps<{ routine: RoutineSummary }>();

const kindLabel = (block: RoutineSummaryBlock): string | null => {
    if (block.type === 'circuit') {
        return 'Circuit';
    }

    if (block.type === 'superset') {
        return 'Superset';
    }

    return null;
};

const headerSummary = [
    routine.default_exercise_profile_name ?? 'No routine profile',
    formatProgressionSummary(routine.progression_style, routine.progressive_mid_block),
    `Deload ${formatDeloadSummary(routine.deload_every_n)}`,
].join(' · ');
</script>

<template>
    <div class="flex flex-col gap-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="font-mono text-xs tracking-wide text-primary uppercase">Routine</p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ routine.name }}</h1>
                <p class="mt-1 font-mono text-xs text-muted-foreground">{{ headerSummary }}</p>
            </div>
            <Button size="pill" as-child>
                <Link :href="route('routines.edit', routine.slug)">Edit</Link>
            </Button>
        </div>

        <p v-if="!routine.blocks.length" class="rounded-xl border border-border bg-card px-4 py-6 text-sm text-muted-foreground">
            No exercises yet.
            <Link :href="route('routines.edit', routine.slug)" class="font-medium text-primary underline-offset-2 hover:underline"
                >Open the editor</Link
            >
            to add the first one.
        </p>

        <section v-for="block in routine.blocks" :key="block.position" class="overflow-hidden rounded-xl border border-border bg-card">
            <header class="flex flex-wrap items-baseline gap-x-2 gap-y-0.5 border-b border-border bg-card/60 px-4 py-2.5">
                <p class="font-medium">{{ blockTitle(block) }}</p>
                <p v-if="kindLabel(block)" class="font-mono text-xs text-primary uppercase">{{ kindLabel(block) }}</p>
            </header>

            <div class="divide-y divide-border">
                <div v-if="block.warm_up" class="px-4 py-3">
                    <p class="font-mono text-xs tracking-wide text-muted-foreground uppercase">
                        Warm-up · rest {{ formatRest(block.warm_up.rest_seconds) }}
                    </p>
                    <ul class="mt-1.5 space-y-1 border-l-2 border-muted pl-3">
                        <li v-for="(step, index) in block.warm_up.steps" :key="index" class="font-mono text-sm">
                            {{ warmUpStepLabel(step) }}
                            <span v-if="warmUpStepLoad(step)" class="text-muted-foreground">@ {{ warmUpStepLoad(step) }}</span>
                            <span v-if="step.has_setup_after" class="text-xs text-muted-foreground">· set up</span>
                        </li>
                    </ul>
                </div>

                <div v-if="block.has_setup_after_warm_up" class="px-4 py-2">
                    <p class="font-mono text-xs text-muted-foreground">Set up after warm-up</p>
                </div>
                <div class="px-4 py-3">
                    <p class="font-mono text-xs tracking-wide text-primary uppercase">
                        Working · {{ block.working.set_count }} sets · rest {{ formatRest(block.working.rest_seconds) }}
                    </p>
                    <p v-if="block.type === 'circuit' && block.stage_rest_seconds != null" class="mt-1 font-mono text-xs text-muted-foreground">
                        Station rest {{ formatRest(block.stage_rest_seconds) }}
                    </p>

                    <ul class="mt-2 space-y-2 border-l-2 border-primary/40 pl-3">
                        <li v-for="exercise in block.exercises" :key="exercise.position" class="text-sm">
                            <p class="font-medium text-foreground">{{ exercise.name }}</p>
                            <p class="mt-0.5 font-mono text-sm text-muted-foreground">
                                <span v-if="exercise.working_weight_kg > 0"
                                    >{{ formatKg(exercise.working_weight_kg) }}{{ routine.weight_unit }} ×
                                </span>
                                {{ formatPrescription(exercise) }}
                            </p>
                            <p v-if="exercise.note" class="mt-0.5 text-xs text-muted-foreground italic">{{ exercise.note }}</p>
                            <p
                                v-for="dropset in block.working.dropsets"
                                :key="dropset.set_index"
                                class="mt-0.5 font-mono text-xs text-muted-foreground"
                            >
                                Dropset · set {{ dropset.set_index + 1 }} · {{ dropsetLabel(dropset) }} {{ routine.weight_unit }}
                            </p>
                            <p v-if="hasDeload(exercise)" class="mt-0.5 font-mono text-xs text-muted-foreground">
                                Deload · {{ deloadLabel(exercise) }}
                            </p>
                        </li>
                    </ul>
                </div>

                <div v-if="block.has_setup_after" class="px-4 py-2">
                    <p class="font-mono text-xs text-muted-foreground">Set up after this exercise</p>
                </div>
            </div>
        </section>

        <p class="font-mono text-xs text-muted-foreground">Last updated {{ routine.updated_at }}</p>
    </div>
</template>
