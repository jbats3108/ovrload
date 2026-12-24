<script setup lang="ts">
import DumbbellGuideCard from '@/workouts/components/DumbbellGuideCard.vue';
import PlateGuideCard from '@/workouts/components/PlateGuideCard.vue';
import { useWorkoutPlayer } from '@/workouts/composables/useWorkoutPlayer';
import { computed } from 'vue';

const { focus, setupHint, setupSteps, workout, plateProfile, acknowledgeSetup, changeSetupPlate, applySetupNearestLoad } = useWorkoutPlayer();

const isCircuitSetup = computed(() => focus.value.kind === 'setup' && focus.value.phase === 'before_circuit');
</script>

<template>
    <div class="flex min-h-0 flex-1 flex-col overflow-y-auto overscroll-contain px-6 py-4 text-center">
        <div class="mx-auto flex min-h-full w-full max-w-md flex-col">
            <div class="flex flex-1 flex-col items-center justify-center gap-6">
                <div class="space-y-2">
                    <p class="text-sm tracking-widest text-muted-foreground uppercase">
                        {{ isCircuitSetup ? 'Circuit' : 'Setup' }}
                    </p>
                    <p class="text-2xl font-semibold">
                        {{ isCircuitSetup ? 'Circuit preview' : 'Change equipment, then continue' }}
                    </p>
                    <p class="text-lg font-medium text-foreground">{{ setupHint }}</p>
                </div>

                <div class="flex w-full flex-col gap-6">
                    <div v-for="step in setupSteps" :key="step.setId" class="space-y-3 text-center">
                        <p v-if="step.letter" class="font-mono text-sm font-semibold tracking-wide text-primary uppercase">
                            {{ step.letter }}
                        </p>
                        <p class="text-xl font-semibold">{{ step.exerciseName }}</p>
                        <p class="text-sm text-muted-foreground">
                            {{ step.groupLabel }} · Set {{ step.setNumber }}/{{ step.setCount }}
                            <span v-if="step.isDropset"> · Dropset</span>
                            <span v-if="setupSteps.length > 2"> · Circuit</span>
                            <span v-else-if="setupSteps.length === 2"> · Superset</span>
                        </p>
                        <p
                            v-if="step.weightLabel != null || step.reps != null || step.targetDurationSeconds != null"
                            class="font-mono text-2xl font-semibold tracking-tight text-foreground"
                        >
                            <span v-if="step.weightLabel != null && Number(step.weightLabel) > 0"
                                >{{ step.weightLabel }}{{ workout.weight_unit }}</span
                            >
                            <span v-if="step.prescriptionMode === 'duration' && step.targetDurationSeconds != null">
                                <span v-if="step.weightLabel != null && Number(step.weightLabel) > 0"> × </span>
                                {{ step.targetDurationSeconds }}s
                            </span>
                            <span v-else-if="step.reps != null">
                                <span v-if="step.weightLabel != null && Number(step.weightLabel) > 0"> × </span>
                                {{ step.reps }} reps
                            </span>
                        </p>
                        <PlateGuideCard
                            v-if="step.plateLoad && step.formatPlateStack"
                            :plate-load="step.plateLoad"
                            :format-plate-stack="step.formatPlateStack"
                            :weight-unit="workout.weight_unit"
                            :plate-profile="plateProfile"
                            @change-plate="(denominationG, change) => changeSetupPlate(step.setId, denominationG, change)"
                            @apply-nearest="applySetupNearestLoad(step.setId)"
                        />
                        <DumbbellGuideCard
                            v-if="step.dumbbellGuide"
                            :guide="step.dumbbellGuide"
                            :off-rack-segments="step.offRackSegments"
                            :weight-unit="workout.weight_unit"
                        />
                    </div>
                </div>
            </div>

            <button
                type="button"
                class="mt-6 w-full shrink-0 rounded-full bg-primary px-8 py-3 text-sm font-semibold text-primary-foreground"
                @click="acknowledgeSetup"
            >
                {{ isCircuitSetup ? 'Start circuit' : 'Setup done' }}
            </button>
        </div>
    </div>
</template>
