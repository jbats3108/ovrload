<script setup lang="ts">
import HeadingSmall from '@/components/HeadingSmall.vue';
import InputError from '@/components/InputError.vue';
import { gramsToKg } from '@/lib/plateCalculator';
import { update as dumbbellRackUpdate } from '@/routes/training/dumbbells';
import {
    expandRackRanges,
    formatRackWeightKg,
    MAX_RACK_WEIGHT_G,
    MAX_RACK_WEIGHTS,
    MIN_RACK_STEP_G,
    parseWeightInputToG,
    RACK_PRESETS,
    rangeError,
    type RackRange,
} from '@/settings/lib/dumbbellRack';
import type { DumbbellInventory } from '@/settings/types';
import { useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const { inventory } = defineProps<{
    inventory: DumbbellInventory;
}>();

const weightsG = ref<number[]>([...inventory.weights_g].sort((a, b) => a - b));
const ranges = ref<RackRange[]>([{ start_g: 2500, end_g: 50_000, step_g: 2500 }]);
const addWeightKg = ref<number | null>(null);
const localError = ref<string | null>(null);

const form = useForm<{ weights: { weight_g: number }[] }>({ weights: [] });

/** Any edit after a save invalidates the in-place "Saved." marker. */
const markUnsaved = () => {
    if (form.recentlySuccessful) {
        form.recentlySuccessful = false;
    }
};

const preview = computed(() => expandRackRanges(ranges.value));
const rangeErrors = computed(() => ranges.value.map((range) => rangeError(range)));
const hasRangeError = computed(() => rangeErrors.value.some((message) => message !== null));

const addRange = () => {
    ranges.value.push({ start_g: 0, end_g: 0, step_g: 0 });
};

const removeRange = (index: number) => {
    ranges.value.splice(index, 1);
};

const applyPreset = (preset: (typeof RACK_PRESETS)[number]) => {
    ranges.value = preset.ranges.map((range) => ({ ...range }));
    localError.value = null;
};

const fillFromRanges = () => {
    localError.value = null;

    if (hasRangeError.value) {
        localError.value = 'Fix the ranges before filling the list.';
        return;
    }

    if (preview.value.length === 0) {
        localError.value = 'Those ranges contain no weights.';
        return;
    }

    if (preview.value.length > MAX_RACK_WEIGHTS) {
        localError.value = `Those ranges produce ${preview.value.length} weights. Keep it to ${MAX_RACK_WEIGHTS} or fewer.`;
        return;
    }

    weightsG.value = preview.value;
    markUnsaved();
};

const addWeight = () => {
    const grams = parseWeightInputToG(addWeightKg.value);

    if (grams === null) {
        localError.value = `Enter a weight between 0 and ${gramsToKg(MAX_RACK_WEIGHT_G)} kg.`;
        return;
    }

    localError.value = null;
    weightsG.value = [...new Set([...weightsG.value, grams])].sort((a, b) => a - b);
    addWeightKg.value = null;
    markUnsaved();
};

const removeWeight = (grams: number) => {
    weightsG.value = weightsG.value.filter((weight) => weight !== grams);
    markUnsaved();
};

const save = () => {
    // An empty rack omits the key: an inferred `required` rejects `[]` (ADR-0001).
    form.transform(() => (weightsG.value.length ? { weights: weightsG.value.map((weight_g) => ({ weight_g })) } : {}));
    form.put(dumbbellRackUpdate.url(), { preserveScroll: true });
};
</script>

<template>
    <section class="space-y-6">
        <HeadingSmall
            title="Dumbbell rack"
            description="List the dumbbells you can actually reach, so run-the-rack and the Play dumbbell guide match your gym. Ranges are only an input shortcut — the saved list is the flat set of weights below."
        />
        <form class="space-y-5" @submit.prevent="save">
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-sm font-medium">Build from ranges</p>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="preset in RACK_PRESETS"
                            :key="preset.label"
                            type="button"
                            class="rounded-full border border-border px-3 py-1 text-xs text-muted-foreground hover:bg-card"
                            @click="applyPreset(preset)"
                        >
                            {{ preset.label }}
                        </button>
                    </div>
                </div>

                <div v-for="(range, index) in ranges" :key="index" class="space-y-1">
                    <div class="flex flex-wrap items-end gap-2">
                        <label class="flex flex-col gap-1 text-xs text-muted-foreground">
                            Start kg
                            <input
                                :value="gramsToKg(range.start_g)"
                                type="number"
                                step="0.5"
                                min="0"
                                inputmode="decimal"
                                class="w-20 rounded border border-border bg-card px-2 py-1.5 font-mono text-sm"
                                @input="range.start_g = Math.round(Number(($event.target as HTMLInputElement).value) * 1000) || 0"
                            />
                        </label>
                        <label class="flex flex-col gap-1 text-xs text-muted-foreground">
                            End kg
                            <input
                                :value="gramsToKg(range.end_g)"
                                type="number"
                                step="0.5"
                                min="0"
                                inputmode="decimal"
                                class="w-20 rounded border border-border bg-card px-2 py-1.5 font-mono text-sm"
                                @input="range.end_g = Math.round(Number(($event.target as HTMLInputElement).value) * 1000) || 0"
                            />
                        </label>
                        <label class="flex flex-col gap-1 text-xs text-muted-foreground">
                            Step kg
                            <input
                                :value="gramsToKg(range.step_g)"
                                type="number"
                                :step="gramsToKg(MIN_RACK_STEP_G)"
                                :min="gramsToKg(MIN_RACK_STEP_G)"
                                inputmode="decimal"
                                class="w-20 rounded border border-border bg-card px-2 py-1.5 font-mono text-sm"
                                @input="range.step_g = Math.round(Number(($event.target as HTMLInputElement).value) * 1000) || 0"
                            />
                        </label>
                        <button
                            type="button"
                            class="pb-2 text-xs text-muted-foreground hover:text-destructive disabled:opacity-30"
                            :disabled="ranges.length === 1"
                            @click="removeRange(index)"
                        >
                            Remove
                        </button>
                    </div>
                    <p v-if="rangeErrors[index]" class="text-xs text-destructive">{{ rangeErrors[index] }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" class="text-xs text-primary" @click="addRange">+ Range</button>
                    <button
                        type="button"
                        class="rounded-full border border-primary/40 bg-primary/10 px-4 py-1.5 text-xs font-medium text-primary"
                        @click="fillFromRanges"
                    >
                        Fill list from ranges
                    </button>
                    <span class="text-xs text-muted-foreground"> {{ preview.length }} weight{{ preview.length === 1 ? '' : 's' }} in ranges </span>
                </div>
            </div>
            <div class="space-y-3 border-t border-border pt-5">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div class="flex items-end gap-2">
                        <label class="flex flex-col gap-1 text-xs text-muted-foreground">
                            Add a single weight (kg)
                            <input
                                v-model.number="addWeightKg"
                                data-testid="add-weight-input"
                                type="number"
                                step="0.25"
                                min="0"
                                inputmode="decimal"
                                class="w-24 rounded border border-border bg-card px-2 py-1.5 font-mono text-sm"
                            />
                        </label>
                        <button
                            type="button"
                            class="rounded-full border border-border px-3 py-1.5 text-xs text-muted-foreground hover:bg-card"
                            @click="addWeight"
                        >
                            Add weight
                        </button>
                    </div>
                    <p class="text-xs text-muted-foreground" data-testid="rack-count">
                        {{ weightsG.length }} weight{{ weightsG.length === 1 ? '' : 's' }} in the list
                    </p>
                </div>

                <div v-if="weightsG.length" class="flex flex-wrap gap-1.5" data-testid="rack-weights">
                    <span
                        v-for="gram in weightsG"
                        :key="gram"
                        class="inline-flex items-center gap-1.5 rounded-full border border-border bg-card px-2.5 py-1 font-mono text-xs"
                    >
                        {{ formatRackWeightKg(gram) }}
                        <button
                            type="button"
                            class="text-muted-foreground hover:text-destructive"
                            :aria-label="`Remove ${formatRackWeightKg(gram)} kg`"
                            @click="removeWeight(gram)"
                        >
                            ×
                        </button>
                    </span>
                </div>
                <p v-else class="text-xs text-muted-foreground">No dumbbells yet. Build a range and fill the list, or add single weights.</p>

                <p v-if="localError" class="text-xs text-destructive">{{ localError }}</p>
                <InputError :message="form.errors.weights" />
            </div>

            <div class="flex items-center gap-4">
                <button
                    type="submit"
                    class="rounded-full bg-primary px-5 py-2 text-sm font-semibold text-primary-foreground disabled:opacity-50"
                    :disabled="form.processing"
                >
                    {{ form.processing ? 'Saving…' : 'Save dumbbell rack' }}
                </button>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p v-show="form.recentlySuccessful" data-testid="rack-saved" class="text-sm text-muted-foreground" role="status">
                        Dumbbell rack saved.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
