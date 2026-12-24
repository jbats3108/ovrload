<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import NumberStepper from '@/components/NumberStepper.vue';
import BlockSetupOptions from '@/routines/components/BlockSetupOptions.vue';
import DeloadAlternateFields from '@/routines/components/DeloadAlternateFields.vue';
import DeloadSettings from '@/routines/components/DeloadSettings.vue';
import DropsetEditor from '@/routines/components/DropsetEditor.vue';
import RackHint from '@/routines/components/RackHint.vue';
import EditorDisclosure from '@/routines/components/EditorDisclosure.vue';
import ExercisePicker from '@/routines/components/ExercisePicker.vue';
import ExerciseProfilePicker from '@/routines/components/ExerciseProfilePicker.vue';
import ProgressionSettings from '@/routines/components/ProgressionSettings.vue';
import RoutineEditorErrors from '@/routines/components/RoutineEditorErrors.vue';
import SaveExerciseProfileDialog from '@/routines/components/SaveExerciseProfileDialog.vue';
import { useRoutineEditor } from '@/routines/composables/useRoutineEditor';
import {
    blockSharedRecipeIsCustom,
    exerciseRecipeIsCustom,
    formatBlockSharedRecipeSummary,
    formatExerciseTargetFloorSummary,
} from '@/routines/lib/editorRecipeSummary';
import type { Block, ExerciseProfileOption } from '@/routines/types';
import { setEditorWarmUpMode, type WarmUpWeightMode } from '@/shared/warmUpStep';
import { Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { dashboard } from '@/routes';

const {
    form,
    active,
    activeBlock,
    activeExerciseIndex,
    warmUpExpanded,
    toggleWarmUpExpanded,
    dropsetsExpanded,
    toggleDropsetsExpanded,
    selectBlockExercise,
    exerciseName,
    removeBlock,
    addBlock,
    addCircuitExercise,
    removeCircuitExercise,
    moveCircuitExercise,
    setPrescriptionMode,
    setExerciseDuration,
    setBlockStageRest,
    trimDropsetsToSetCount,
    formatRest,
    warmUpText,
    addWarmUpStep,
    removeWarmUpStep,
    clearWarmUp,
    dropsetSummary,
    profileOptions,
    applyProfile,
    customiseExercise,
    cancelExerciseCustomise,
    hasExerciseCustomiseSnapshot,
    customiseSharedRecipe,
    cancelSharedCustomise,
    hasSharedCustomiseSnapshot,
    setRoutineProfile,
    setExerciseTarget,
    setExerciseFloor,
    exerciseFloorPlaceholder,
    markSharedCustom,
    exerciseProfileIsOutdated,
    sharedProfileIsOutdated,
    registerProfile,
    rackWeightsG,
    equipmentForExercise,
    save,
    duplicateRoutine,
    deleteRoutine,
    mutating,
} = useRoutineEditor();

/** First mobile sheet = routine chrome; later tabs = one exercise stage each. */
const mobilePane = ref<'routine' | 'exercise'>('routine');

const routineProfileModel = computed({
    get: () => form.default_exercise_profile_id ?? null,
    set: (profileId: number | null) => {
        void setRoutineProfile(profileId);
    },
});

const saveDialogOpen = ref(false);
const saveDialogBlock = ref<Block | null>(null);
const saveDialogExerciseIndex = ref(0);

const openRoutinePane = (): void => {
    mobilePane.value = 'routine';
};

const openExercisePane = (blockIndex: number, exerciseIndex = 0): void => {
    mobilePane.value = 'exercise';
    selectBlockExercise(blockIndex, exerciseIndex);
};

const addExerciseBlock = (type: 'single' | 'superset' | 'circuit' | boolean): void => {
    addBlock(type);
    openExercisePane(form.blocks.length - 1);
};

const openSaveProfile = (block: Block, exerciseIndex: number): void => {
    saveDialogBlock.value = block;
    saveDialogExerciseIndex.value = exerciseIndex;
    saveDialogOpen.value = true;
};

const saveProfile = (profile: ExerciseProfileOption): void => {
    if (saveDialogBlock.value === null) {
        return;
    }

    registerProfile(profile);
    applyProfile(saveDialogBlock.value, profile.id, saveDialogExerciseIndex.value);
};

const onCustomiseSharedRecipe = (block: Block): void => {
    customiseSharedRecipe(block);
    if (!warmUpExpanded.value) {
        toggleWarmUpExpanded();
    }
};
</script>

<template>
    <div class="flex flex-col md:hidden">
        <div class="px-4 pt-3 pb-4">
            <div class="flex gap-2 overflow-x-auto pb-1" data-mobile-stage-tabs>
                <button
                    type="button"
                    data-routine-pane-tab
                    class="shrink-0 rounded-lg border px-3 py-2 text-left text-sm"
                    :class="mobilePane === 'routine' ? 'border-primary bg-primary/10 text-primary' : 'border-border text-muted-foreground'"
                    @click="openRoutinePane"
                >
                    <div class="font-mono text-xs">Routine</div>
                    <div class="max-w-28 truncate">{{ form.name || 'Untitled' }}</div>
                </button>
                <button
                    v-for="(b, i) in form.blocks"
                    :key="i"
                    type="button"
                    class="shrink-0 rounded-lg border px-3 py-2 text-left text-sm"
                    :class="
                        mobilePane === 'exercise' && i === active
                            ? 'border-primary bg-primary/10 text-primary'
                            : 'border-border text-muted-foreground'
                    "
                    @click="openExercisePane(i)"
                >
                    <div class="font-mono text-xs">{{ i + 1 }}{{ b.type === 'circuit' ? ' Circuit' : b.is_superset ? ' SS' : '' }}</div>
                    <div class="max-w-28 truncate">
                        {{ exerciseName(b.exercises[0]?.exercise_id) }}{{ b.type === 'circuit' ? ` +${b.exercises.length - 1}` : '' }}
                    </div>
                </button>
            </div>
        </div>

        <main v-if="mobilePane === 'routine'" class="mx-auto flex w-full max-w-lg flex-col gap-4 px-4 pb-4" data-routine-pane>
            <div class="rounded-2xl border border-border bg-card p-4">
                <h2 class="text-base font-semibold">Routine</h2>
                <p class="mt-1 text-xs text-muted-foreground">Name, default profile for new exercises, Progression, and Deload for this routine.</p>

                <label class="mt-4 block">
                    <span class="text-xs text-muted-foreground">Name</span>
                    <input
                        v-model="form.name"
                        class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 text-lg font-semibold outline-none focus:border-primary"
                        required
                    />
                    <InputError :message="form.errors.name" />
                </label>

                <div class="mt-4">
                    <ExerciseProfilePicker v-model="routineProfileModel" :profiles="profileOptions" label="Routine profile" />
                    <p class="mt-1 text-xs text-muted-foreground">Used for new exercises; existing ones stay unchanged.</p>
                    <InputError :message="form.errors.default_exercise_profile_id" />
                </div>

                <div class="mt-4 rounded-xl border border-border bg-background/50 p-3">
                    <ProgressionSettings variant="mobile" flush />
                </div>

                <div class="mt-4 rounded-xl border border-border bg-background/50 p-3">
                    <DeloadSettings variant="mobile" flush />
                </div>

                <button
                    type="button"
                    class="mt-4 w-full rounded-xl border border-border px-4 py-3 text-sm text-muted-foreground hover:border-primary hover:text-primary disabled:opacity-50"
                    :disabled="mutating || form.processing"
                    @click="duplicateRoutine"
                >
                    Duplicate routine
                </button>
            </div>

            <div class="flex gap-2">
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-dashed border-border px-3 py-3 text-center text-sm text-muted-foreground hover:border-primary hover:text-primary"
                    @click="addExerciseBlock('single')"
                >
                    + Exercise
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-dashed border-border px-3 py-3 text-center text-sm text-muted-foreground hover:border-primary hover:text-primary"
                    @click="addExerciseBlock('superset')"
                >
                    + Superset
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-dashed border-border px-3 py-3 text-center text-sm text-muted-foreground hover:border-primary hover:text-primary"
                    data-add-circuit-mobile
                    @click="addExerciseBlock('circuit')"
                >
                    + Circuit
                </button>
            </div>
        </main>

        <main v-else-if="activeBlock" class="mx-auto flex w-full max-w-lg flex-col gap-4 px-4 pb-4">
            <div class="rounded-2xl border border-border bg-card p-4">
                <!-- CIRCUIT BLOCK VIEW -->
                <template v-if="activeBlock.type === 'circuit'">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-base font-semibold">Circuit {{ active + 1 }}</h2>
                        <button type="button" class="text-xs text-destructive" @click="removeBlock(active)">Remove</button>
                    </div>

                    <div class="mb-4 rounded-xl border border-border/70 bg-background/50 p-3">
                        <div class="grid grid-cols-2 gap-2">
                            <label class="block">
                                <span class="text-xs text-muted-foreground">Rounds</span>
                                <NumberStepper
                                    :model-value="activeBlock.working.set_count"
                                    :min="1"
                                    :max="20"
                                    size="mobile"
                                    aria-label="Rounds"
                                    class="mt-1"
                                    @update:model-value="(value) => (activeBlock.working.set_count = value)"
                                />
                            </label>
                            <label v-if="activeBlock.exercises.length > 1" class="block">
                                <span class="text-xs text-muted-foreground"
                                    >Station rest ({{ formatRest(activeBlock.stage_rest_seconds ?? 15) }})</span
                                >
                                <input
                                    :value="activeBlock.stage_rest_seconds ?? 15"
                                    type="number"
                                    min="0"
                                    max="3600"
                                    step="5"
                                    data-circuit-station-rest-mobile
                                    class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 font-mono text-lg"
                                    @input="setBlockStageRest(activeBlock, ($event.target as HTMLInputElement).value)"
                                />
                            </label>
                        </div>
                        <div v-if="activeBlock.exercises.length > 1" class="mt-2 flex flex-wrap gap-1">
                            <span class="self-center text-[10px] text-muted-foreground">Presets:</span>
                            <button
                                v-for="preset in [0, 15, 30, 45]"
                                :key="preset"
                                type="button"
                                class="rounded border border-border px-1.5 py-0.5 font-mono text-[10px] hover:bg-muted"
                                @click="setBlockStageRest(activeBlock, preset)"
                            >
                                {{ preset }}s
                            </button>
                        </div>
                        <div class="mt-3 border-t border-border/50 pt-2" :class="activeBlock.exercises.length > 1 ? '' : 'mt-0 border-t-0 pt-0'">
                            <label class="block">
                                <span class="text-xs text-muted-foreground">Round rest ({{ formatRest(activeBlock.working.rest_seconds) }})</span>
                                <input
                                    v-model.number="activeBlock.working.rest_seconds"
                                    type="number"
                                    min="0"
                                    max="3600"
                                    step="15"
                                    data-circuit-round-rest-mobile
                                    class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 font-mono text-lg"
                                />
                            </label>
                            <div class="mt-2 flex flex-wrap gap-1">
                                <span class="self-center text-[10px] text-muted-foreground">Presets:</span>
                                <button
                                    v-for="preset in [30, 60, 90, 120]"
                                    :key="preset"
                                    type="button"
                                    class="rounded border border-border px-1.5 py-0.5 font-mono text-[10px] hover:bg-muted"
                                    @click="activeBlock.working.rest_seconds = preset"
                                >
                                    {{ preset }}s
                                </button>
                            </div>
                        </div>
                    </div>

                    <div
                        v-for="(ex, ei) in activeBlock.exercises"
                        :key="ei"
                        class="mb-4 rounded-xl border border-border/60 bg-background/40 p-3 last:mb-0"
                    >
                        <div class="mb-2 flex items-center justify-between">
                            <span class="font-mono text-xs font-semibold text-primary">Station {{ ei + 1 }}</span>
                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    title="Move up"
                                    :disabled="ei === 0"
                                    class="rounded p-1 text-xs text-muted-foreground hover:bg-muted disabled:opacity-30"
                                    @click="moveCircuitExercise(activeBlock, ei, ei - 1)"
                                >
                                    ↑
                                </button>
                                <button
                                    type="button"
                                    title="Move down"
                                    :disabled="ei === activeBlock.exercises.length - 1"
                                    class="rounded p-1 text-xs text-muted-foreground hover:bg-muted disabled:opacity-30"
                                    @click="moveCircuitExercise(activeBlock, ei, ei + 1)"
                                >
                                    ↓
                                </button>
                                <button
                                    type="button"
                                    title="Remove station"
                                    :disabled="activeBlock.exercises.length <= 1"
                                    class="rounded p-1 text-xs text-muted-foreground hover:text-destructive disabled:opacity-30"
                                    @click="removeCircuitExercise(activeBlock, ei)"
                                >
                                    ✕
                                </button>
                            </div>
                        </div>
                        <ExercisePicker
                            v-model="ex.exercise_id"
                            variant="mobile"
                            :active="ei === activeExerciseIndex"
                            @open="openExercisePane(active, ei)"
                        />
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <label class="block">
                                <span class="text-xs text-muted-foreground">Working kg</span>
                                <input
                                    v-model.number="ex.working_weight_kg"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    inputmode="decimal"
                                    class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 text-center text-2xl font-semibold tabular-nums outline-none focus:border-primary"
                                />
                                <RackHint
                                    variant="mobile"
                                    :weights-g="rackWeightsG"
                                    :weight-kg="ex.working_weight_kg"
                                    :equipment="equipmentForExercise(ex.exercise_id)"
                                    @apply="ex.working_weight_kg = $event"
                                />
                            </label>
                            <div class="flex flex-col justify-end">
                                <span class="mb-1 text-xs text-muted-foreground">Prescription</span>
                                <div class="flex h-11 items-center gap-1">
                                    <button
                                        type="button"
                                        class="flex-1 rounded-lg py-2 text-xs font-medium transition-colors"
                                        :class="
                                            ex.prescription_mode !== 'duration'
                                                ? 'bg-primary text-primary-foreground'
                                                : 'border border-border text-muted-foreground hover:bg-muted'
                                        "
                                        @click="setPrescriptionMode(activeBlock, ex, 'reps')"
                                    >
                                        Reps
                                    </button>
                                    <button
                                        type="button"
                                        class="flex-1 rounded-lg py-2 text-xs font-medium transition-colors"
                                        :class="
                                            ex.prescription_mode === 'duration'
                                                ? 'bg-primary text-primary-foreground'
                                                : 'border border-border text-muted-foreground hover:bg-muted'
                                        "
                                        @click="setPrescriptionMode(activeBlock, ex, 'duration')"
                                    >
                                        Time
                                    </button>
                                </div>
                            </div>
                        </div>
                        <label class="mt-2 block">
                            <span class="text-xs text-muted-foreground">Exercise note</span>
                            <input
                                v-model="ex.note"
                                type="text"
                                maxlength="64"
                                placeholder="e.g. Pin 8"
                                class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 text-sm outline-none focus:border-primary"
                            />
                        </label>
                        <div v-if="ex.prescription_mode === 'duration'" class="mt-2 rounded-xl border border-border/70 bg-background/50 p-2.5">
                            <label class="block">
                                <span class="text-xs text-muted-foreground">Duration (seconds)</span>
                                <input
                                    :value="ex.prescribed_duration_seconds ?? 30"
                                    type="number"
                                    min="1"
                                    max="3600"
                                    data-exercise-duration-mobile
                                    class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 font-mono text-lg"
                                    @input="setExerciseDuration(ex, ($event.target as HTMLInputElement).value)"
                                />
                            </label>
                            <div class="mt-2 flex flex-wrap gap-1">
                                <button
                                    v-for="preset in [15, 30, 45, 60]"
                                    :key="preset"
                                    type="button"
                                    class="rounded border border-border px-2 py-1 font-mono text-xs hover:bg-muted"
                                    @click="setExerciseDuration(ex, preset)"
                                >
                                    {{ preset }}s
                                </button>
                            </div>
                        </div>
                        <div v-else class="mt-2">
                            <label class="block">
                                <span class="text-xs text-muted-foreground">Target reps</span>
                                <NumberStepper
                                    :model-value="ex.prescribed_reps"
                                    :min="1"
                                    :max="100"
                                    size="mobile"
                                    aria-label="Target reps"
                                    data-exercise-target-mobile
                                    class="mt-1"
                                    @update:model-value="(value) => setExerciseTarget(ex, value == null ? '' : String(value))"
                                />
                            </label>
                        </div>
                    </div>

                    <button
                        type="button"
                        class="mt-2 w-full rounded-xl border border-dashed border-border py-2.5 text-center text-xs font-medium text-primary hover:bg-muted"
                        data-add-circuit-station-mobile
                        @click="addCircuitExercise(activeBlock)"
                    >
                        + Add exercise to circuit
                    </button>

                    <div class="mt-3 border-t border-border pt-3">
                        <BlockSetupOptions :block-index="active" variant="mobile" />
                    </div>
                </template>

                <!-- SINGLE / SUPERSET BLOCK VIEW -->
                <template v-else>
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-base font-semibold">
                            Exercise {{ active + 1 }}
                            <span v-if="activeBlock.is_superset" class="ml-2 text-sm font-normal text-primary">Superset</span>
                        </h2>
                        <button type="button" class="text-xs text-destructive" @click="removeBlock(active)">Remove</button>
                    </div>

                    <div v-for="(ex, ei) in activeBlock.exercises" :key="ei" class="mb-4 last:mb-0">
                        <p v-if="activeBlock.is_superset" class="mb-1 font-mono text-xs text-muted-foreground">
                            {{ ei === 0 ? 'A' : 'B' }}
                        </p>
                        <ExercisePicker
                            v-model="ex.exercise_id"
                            variant="mobile"
                            :active="ei === activeExerciseIndex"
                            @open="openExercisePane(active, ei)"
                        />
                        <div class="mt-2 grid grid-cols-2 gap-2">
                            <label class="block">
                                <span class="text-xs text-muted-foreground">Working kg</span>
                                <input
                                    v-model.number="ex.working_weight_kg"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    inputmode="decimal"
                                    class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 text-center text-2xl font-semibold tabular-nums outline-none focus:border-primary"
                                />
                                <RackHint
                                    variant="mobile"
                                    :weights-g="rackWeightsG"
                                    :weight-kg="ex.working_weight_kg"
                                    :equipment="equipmentForExercise(ex.exercise_id)"
                                    @apply="ex.working_weight_kg = $event"
                                />
                            </label>
                            <div v-if="!activeBlock.is_superset" class="flex flex-col justify-end">
                                <span class="mb-1 text-xs text-muted-foreground">Prescription</span>
                                <div class="flex h-11 items-center gap-1">
                                    <button
                                        type="button"
                                        class="flex-1 rounded-lg py-2 text-xs font-medium transition-colors"
                                        :class="
                                            ex.prescription_mode !== 'duration'
                                                ? 'bg-primary text-primary-foreground'
                                                : 'border border-border text-muted-foreground hover:bg-muted'
                                        "
                                        @click="setPrescriptionMode(activeBlock, ex, 'reps')"
                                    >
                                        Reps
                                    </button>
                                    <button
                                        type="button"
                                        class="flex-1 rounded-lg py-2 text-xs font-medium transition-colors"
                                        :class="
                                            ex.prescription_mode === 'duration'
                                                ? 'bg-primary text-primary-foreground'
                                                : 'border border-border text-muted-foreground hover:bg-muted'
                                        "
                                        @click="setPrescriptionMode(activeBlock, ex, 'duration')"
                                    >
                                        Time
                                    </button>
                                </div>
                            </div>
                            <ExerciseProfilePicker
                                v-else
                                :model-value="ex.exercise_profile_id ?? null"
                                :profiles="profileOptions"
                                variant="compact"
                                :required="false"
                                label="Profile"
                                :outdated="exerciseProfileIsOutdated(activeBlock, ei)"
                                @update:model-value="applyProfile(activeBlock, $event, ei)"
                            />
                        </div>
                        <ExerciseProfilePicker
                            v-if="!activeBlock.is_superset"
                            class="mt-2"
                            :model-value="ex.exercise_profile_id ?? null"
                            :profiles="profileOptions"
                            variant="compact"
                            :required="false"
                            label="Profile"
                            :outdated="exerciseProfileIsOutdated(activeBlock, ei)"
                            @update:model-value="applyProfile(activeBlock, $event, ei)"
                        />
                        <label class="mt-2 block">
                            <span class="text-xs text-muted-foreground">Exercise note</span>
                            <input
                                v-model="ex.note"
                                type="text"
                                maxlength="64"
                                placeholder="e.g. Pin 8"
                                class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 text-sm outline-none focus:border-primary"
                            />
                        </label>

                        <div v-if="ex.prescription_mode === 'duration'" class="mt-2 rounded-xl border border-border/70 bg-background/50 p-2.5">
                            <label class="block">
                                <span class="text-xs text-muted-foreground">Duration (seconds)</span>
                                <input
                                    :value="ex.prescribed_duration_seconds ?? 30"
                                    type="number"
                                    min="1"
                                    max="3600"
                                    data-exercise-duration-mobile
                                    class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 font-mono text-lg"
                                    @input="setExerciseDuration(ex, ($event.target as HTMLInputElement).value)"
                                />
                            </label>
                            <div class="mt-2 flex flex-wrap gap-1">
                                <button
                                    v-for="preset in [15, 30, 45, 60]"
                                    :key="preset"
                                    type="button"
                                    class="rounded border border-border px-2 py-1 font-mono text-xs hover:bg-muted"
                                    @click="setExerciseDuration(ex, preset)"
                                >
                                    {{ preset }}s
                                </button>
                            </div>
                        </div>

                        <template v-else-if="exerciseRecipeIsCustom(ex)">
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                <label class="block">
                                    <span class="text-xs text-muted-foreground">Target reps</span>
                                    <NumberStepper
                                        :model-value="ex.prescribed_reps"
                                        :min="1"
                                        :max="100"
                                        size="mobile"
                                        aria-label="Target reps"
                                        data-exercise-target
                                        class="mt-1"
                                        @update:model-value="(value) => setExerciseTarget(ex, value == null ? '' : String(value))"
                                    />
                                </label>
                                <label class="block">
                                    <span class="text-xs text-muted-foreground">Floor</span>
                                    <NumberStepper
                                        :model-value="ex.achievement_floor"
                                        :min="1"
                                        :max="100"
                                        size="mobile"
                                        aria-label="Floor"
                                        data-exercise-floor
                                        :placeholder="exerciseFloorPlaceholder(activeBlock, ei)"
                                        class="mt-1"
                                        @update:model-value="(value) => setExerciseFloor(ex, value == null ? '' : String(value))"
                                    />
                                </label>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1">
                                <button
                                    type="button"
                                    class="text-left text-xs text-primary underline-offset-2 hover:underline"
                                    @click="openSaveProfile(activeBlock, ei)"
                                >
                                    Save as profile
                                </button>
                                <button
                                    v-if="hasExerciseCustomiseSnapshot(activeBlock, ei)"
                                    type="button"
                                    class="text-left text-xs text-muted-foreground underline-offset-2 hover:underline"
                                    data-cancel-customise-exercise
                                    @click="cancelExerciseCustomise(activeBlock, ei)"
                                >
                                    Cancel
                                </button>
                            </div>
                        </template>
                        <div v-else class="mt-2 rounded-xl border border-border/60 bg-background/50 px-3 py-2">
                            <p class="font-mono text-sm text-foreground">
                                {{ formatExerciseTargetFloorSummary(ex, exerciseFloorPlaceholder(activeBlock, ei)) }}
                            </p>
                            <p class="mt-0.5 text-xs text-muted-foreground">From profile — tap Customise to override.</p>
                            <button
                                type="button"
                                class="mt-1 text-xs text-primary underline-offset-2 hover:underline"
                                data-customise-exercise
                                @click="customiseExercise(activeBlock, ei)"
                            >
                                Customise
                            </button>
                        </div>

                        <DeloadAlternateFields
                            :deload-exercise-id="ex.deload_exercise_id"
                            :deload-working-weight-kg="ex.deload_working_weight_kg"
                            :deload-note="ex.deload_note ?? null"
                            :working-weight-kg="ex.working_weight_kg"
                            variant="mobile"
                            @update:deload-exercise-id="ex.deload_exercise_id = $event"
                            @update:deload-working-weight-kg="ex.deload_working_weight_kg = $event"
                            @update:deload-note="ex.deload_note = $event"
                        />
                    </div>
                    <p v-if="activeBlock.exercises.some(exerciseRecipeIsCustom)" class="mt-1 text-xs text-muted-foreground">
                        Blank Floor uses that exercise's profile. Custom exercises fall back to Preferences. Weight bumps follow the exercise Target
                        reps.
                    </p>

                    <div class="grid grid-cols-2 items-stretch gap-x-4 gap-y-2 border-t border-border pt-4">
                        <span class="text-xs text-muted-foreground">Working sets</span>
                        <span class="text-xs text-muted-foreground">Rest</span>
                        <NumberStepper
                            :model-value="activeBlock.working.set_count"
                            :min="1"
                            :max="20"
                            size="mobile"
                            aria-label="Working sets"
                            @update:model-value="
                                (value) => {
                                    activeBlock.working.set_count = value;
                                    trimDropsetsToSetCount(activeBlock);
                                }
                            "
                        />
                        <div v-if="blockSharedRecipeIsCustom(activeBlock)" class="flex min-h-0 flex-col gap-2">
                            <details class="flex min-h-0 flex-1 flex-col">
                                <summary
                                    class="flex h-full min-h-[3.25rem] cursor-pointer items-center justify-center rounded-xl border border-border bg-background px-3 font-mono text-2xl font-semibold tabular-nums"
                                >
                                    {{ formatRest(activeBlock.working.rest_seconds) }}
                                    <span v-if="sharedProfileIsOutdated(activeBlock)" class="ml-2 text-sm font-normal text-amber-400"
                                        >· Update available</span
                                    >
                                </summary>
                                <input
                                    v-model.number="activeBlock.working.rest_seconds"
                                    type="number"
                                    min="0"
                                    max="3600"
                                    step="15"
                                    class="mt-2 w-full rounded-xl border border-border bg-background px-3 py-2.5 font-mono text-lg"
                                    @input="markSharedCustom(activeBlock)"
                                />
                            </details>
                            <button
                                v-if="hasSharedCustomiseSnapshot(activeBlock)"
                                type="button"
                                class="text-xs text-muted-foreground underline-offset-2 hover:underline"
                                data-cancel-customise-shared
                                @click="cancelSharedCustomise(activeBlock)"
                            >
                                Cancel
                            </button>
                        </div>
                        <div v-else class="flex min-h-[3.25rem] flex-col justify-center">
                            <p class="text-center font-mono text-2xl font-semibold text-foreground tabular-nums">
                                {{ formatRest(activeBlock.working.rest_seconds) }}
                            </p>
                            <p v-if="sharedProfileIsOutdated(activeBlock)" class="text-center text-xs text-amber-400">Update available</p>
                        </div>
                    </div>

                    <div
                        v-if="!blockSharedRecipeIsCustom(activeBlock)"
                        class="mt-3 rounded-xl border border-border/60 bg-background/50 px-3 py-2"
                        data-shared-recipe-summary
                    >
                        <p class="truncate font-mono text-sm text-foreground">{{ formatBlockSharedRecipeSummary(activeBlock) }}</p>
                        <p class="mt-0.5 text-xs text-muted-foreground">Rest &amp; warm-up from profile.</p>
                        <button
                            type="button"
                            class="mt-1 text-xs text-primary underline-offset-2 hover:underline"
                            data-customise-shared
                            @click="onCustomiseSharedRecipe(activeBlock)"
                        >
                            Customise
                        </button>
                    </div>

                    <EditorDisclosure
                        v-if="!activeBlock.is_superset && activeBlock.exercises[0]?.prescription_mode !== 'duration'"
                        data-dropset-editor
                        :expanded="dropsetsExpanded"
                        label="Dropsets"
                        :summary="dropsetSummary(activeBlock) || 'None'"
                        @toggle="toggleDropsetsExpanded"
                    >
                        <DropsetEditor :block="activeBlock" variant="mobile" />
                    </EditorDisclosure>

                    <EditorDisclosure
                        v-if="blockSharedRecipeIsCustom(activeBlock)"
                        :expanded="warmUpExpanded"
                        label="Warm-up"
                        :summary="activeBlock.warm_up.steps.length ? warmUpText(activeBlock) : 'None'"
                        @toggle="toggleWarmUpExpanded"
                    >
                        <div class="space-y-2" data-warmup-editor>
                            <label class="block">
                                <span class="text-xs text-muted-foreground">Warm-up rest ({{ formatRest(activeBlock.warm_up.rest_seconds) }})</span>
                                <input
                                    v-model.number="activeBlock.warm_up.rest_seconds"
                                    type="number"
                                    min="0"
                                    step="15"
                                    class="mt-1 w-full rounded-xl border border-border bg-background px-3 py-2 font-mono text-lg"
                                    @input="markSharedCustom(activeBlock)"
                                />
                            </label>
                            <div v-for="(step, si) in activeBlock.warm_up.steps" :key="si" class="flex items-center gap-1.5">
                                <select
                                    :value="step.mode ?? 'percent'"
                                    class="rounded-lg border border-border bg-background px-2 py-1.5 text-xs"
                                    aria-label="Warm-up mode"
                                    @change="
                                        setEditorWarmUpMode(step, ($event.target as HTMLSelectElement).value as WarmUpWeightMode);
                                        markSharedCustom(activeBlock);
                                    "
                                >
                                    <option value="percent">%</option>
                                    <option value="bar">Bar</option>
                                    <option value="fixed">kg</option>
                                </select>
                                <input
                                    v-if="(step.mode ?? 'percent') === 'percent'"
                                    v-model.number="step.percent"
                                    type="number"
                                    min="1"
                                    max="100"
                                    class="w-16 rounded-lg border border-border bg-background px-2 py-1.5 font-mono text-sm"
                                    aria-label="Warm-up percent"
                                    @input="markSharedCustom(activeBlock)"
                                />
                                <input
                                    v-else-if="step.mode === 'fixed'"
                                    v-model.number="step.weight_kg"
                                    type="number"
                                    min="0.25"
                                    max="1000"
                                    step="0.25"
                                    class="w-16 rounded-lg border border-border bg-background px-2 py-1.5 font-mono text-sm"
                                    aria-label="Warm-up fixed weight"
                                    @input="markSharedCustom(activeBlock)"
                                />
                                <span class="text-xs text-muted-foreground">×</span>
                                <NumberStepper
                                    :model-value="step.reps"
                                    :min="1"
                                    :max="100"
                                    size="compact"
                                    aria-label="Warm-up reps"
                                    @update:model-value="
                                        (value) => {
                                            step.reps = value;
                                            markSharedCustom(activeBlock);
                                        }
                                    "
                                />
                                <label
                                    v-if="si < activeBlock.warm_up.steps.length - 1"
                                    class="flex items-center gap-1 text-xs text-muted-foreground"
                                    title="Setup after this warm-up"
                                >
                                    <input v-model="step.has_setup_after" type="checkbox" />
                                    Setup
                                </label>
                                <button
                                    type="button"
                                    class="ml-auto text-xs text-muted-foreground hover:text-destructive"
                                    @click="
                                        markSharedCustom(activeBlock);
                                        removeWarmUpStep(activeBlock, si);
                                    "
                                >
                                    −
                                </button>
                            </div>
                            <div class="flex items-center gap-3">
                                <button
                                    type="button"
                                    class="text-xs text-primary"
                                    @click="
                                        markSharedCustom(activeBlock);
                                        addWarmUpStep(activeBlock);
                                    "
                                >
                                    + Step
                                </button>
                                <button
                                    v-if="activeBlock.warm_up.steps.length"
                                    type="button"
                                    class="text-xs text-muted-foreground hover:text-destructive"
                                    @click="
                                        markSharedCustom(activeBlock);
                                        clearWarmUp(activeBlock);
                                    "
                                >
                                    Clear warm-up
                                </button>
                            </div>
                        </div>
                    </EditorDisclosure>

                    <div class="mt-3 border-t border-border pt-3">
                        <BlockSetupOptions :block-index="active" variant="mobile" />
                    </div>
                </template>
            </div>

            <div class="flex gap-2">
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-dashed border-border px-3 py-3 text-center text-sm text-muted-foreground hover:border-primary hover:text-primary"
                    @click="addExerciseBlock('single')"
                >
                    + Exercise
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-dashed border-border px-3 py-3 text-center text-sm text-muted-foreground hover:border-primary hover:text-primary"
                    @click="addExerciseBlock('superset')"
                >
                    + Superset
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-dashed border-border px-3 py-3 text-center text-sm text-muted-foreground hover:border-primary hover:text-primary"
                    data-add-circuit-mobile
                    @click="addExerciseBlock('circuit')"
                >
                    + Circuit
                </button>
            </div>
        </main>

        <div v-else class="px-4 pb-4">
            <p class="py-8 text-center text-muted-foreground">No exercises yet.</p>
            <div class="flex gap-2">
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-dashed border-border px-3 py-3 text-center text-sm text-muted-foreground hover:border-primary hover:text-primary"
                    @click="addExerciseBlock('single')"
                >
                    + Exercise
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-dashed border-border px-3 py-3 text-center text-sm text-muted-foreground hover:border-primary hover:text-primary"
                    @click="addExerciseBlock('superset')"
                >
                    + Superset
                </button>
                <button
                    type="button"
                    class="flex-1 rounded-xl border border-dashed border-border px-3 py-3 text-center text-sm text-muted-foreground hover:border-primary hover:text-primary"
                    data-add-circuit-mobile
                    @click="addExerciseBlock('circuit')"
                >
                    + Circuit
                </button>
            </div>
        </div>

        <div class="mx-auto flex w-full max-w-lg flex-col gap-3 px-4 pb-4">
            <RoutineEditorErrors />
            <div class="flex justify-center gap-2">
                <Link :href="dashboard.url()" class="rounded-full border border-border bg-background px-4 py-3 text-sm text-muted-foreground">
                    Cancel
                </Link>
                <button
                    type="button"
                    class="rounded-full border border-destructive/50 bg-background px-4 py-3 text-sm text-destructive disabled:opacity-50"
                    :disabled="mutating || form.processing"
                    @click="deleteRoutine"
                >
                    Delete
                </button>
                <button
                    type="button"
                    class="rounded-full bg-primary px-4 py-3 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                    :disabled="form.processing || mutating"
                    @click="save"
                >
                    Save
                </button>
            </div>
        </div>
        <SaveExerciseProfileDialog
            v-if="saveDialogBlock"
            v-model:open="saveDialogOpen"
            :block="saveDialogBlock"
            :exercise-index="saveDialogExerciseIndex"
            @saved="saveProfile"
        />
    </div>
</template>
