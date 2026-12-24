<script setup lang="ts">
import { useRoutineEditor } from '@/routines/composables/useRoutineEditor';
import { dropsetEditorDensity } from '@/routines/lib/editorDensity';
import type { Block, EditorDensity } from '@/routines/types';
import { computed } from 'vue';

const { block, variant = 'desktop' } = defineProps<{
    block: Block;
    variant?: EditorDensity;
}>();

const d = computed(() => dropsetEditorDensity[variant]);

const {
    isDropsetSlot,
    setSlotKind,
    dropsetForIndex,
    removeDropsetSegment,
    addDropsetSegment,
    rackStart,
    rackEnd,
    rackStep,
    applyRunTheRack,
    rackFillFor,
    applyDropsetRackFill,
    offRackDropsetWeights,
    snapDropsetToRack,
    blockUsesDumbbells,
} = useRoutineEditor();

const rackFill = computed(() => rackFillFor(block));
const offRackSegments = (index: number): number[] => (blockUsesDumbbells(block) ? offRackDropsetWeights(block, index) : []);
</script>

<template>
    <div v-for="setIndex in Math.max(0, block.working.set_count ?? 0)" :key="setIndex" :class="d.card">
        <div class="mb-2 flex items-center justify-between gap-2">
            <span :class="d.setLabel">Set {{ setIndex }}</span>
            <select
                data-testid="dropset-kind"
                :class="d.select"
                :value="isDropsetSlot(block, setIndex - 1) ? 'dropset' : 'single'"
                @change="setSlotKind(block, setIndex - 1, ($event.target as HTMLSelectElement).value as 'single' | 'dropset')"
            >
                <option value="single">Single</option>
                <option value="dropset">Dropset</option>
            </select>
        </div>
        <template v-if="isDropsetSlot(block, setIndex - 1)">
            <p class="mb-2 text-xs text-muted-foreground">Shared reps: {{ block.exercises[0]?.prescribed_reps ?? '—' }}</p>
            <div v-for="(seg, si) in dropsetForIndex(block, setIndex - 1)!.segments" :key="si" :class="d.segmentRow">
                <input v-model.number="seg.weight_kg" type="number" step="0.01" min="0" inputmode="decimal" :class="d.weightInput" />
                <span class="text-xs text-muted-foreground">kg</span>
                <button
                    type="button"
                    class="ml-auto text-xs text-muted-foreground hover:text-destructive disabled:opacity-30"
                    :disabled="dropsetForIndex(block, setIndex - 1)!.segments.length <= 2"
                    @click="removeDropsetSegment(block, setIndex - 1, si)"
                >
                    −
                </button>
            </div>
            <div :class="d.addDropContainer">
                <button type="button" :class="d.addDropButton" @click="addDropsetSegment(block, setIndex - 1)">+ Drop</button>
            </div>
            <p v-if="offRackSegments(setIndex - 1).length" class="mt-1 text-xs text-muted-foreground">
                {{ offRackSegments(setIndex - 1).length }} segment{{ offRackSegments(setIndex - 1).length === 1 ? '' : 's' }} not on your rack.
                <button type="button" class="text-primary underline-offset-2 hover:underline" @click="snapDropsetToRack(block, setIndex - 1)">
                    Snap to rack
                </button>
            </p>
            <div class="mt-3 border-t border-border pt-2">
                <p class="mb-1 text-xs text-muted-foreground">Run the rack</p>
                <div :class="d.rackControls">
                    <label :class="d.rackLabel">
                        Start
                        <input v-model.number="rackStart" type="number" step="0.01" min="0" inputmode="decimal" :class="d.rackInput" />
                    </label>
                    <label :class="d.rackLabel">
                        End
                        <input v-model.number="rackEnd" type="number" step="0.01" min="0" inputmode="decimal" :class="d.rackInput" />
                    </label>
                    <label v-if="!rackFill.weightsG.length" :class="d.rackLabel">
                        Step
                        <input v-model.number="rackStep" type="number" step="0.5" min="0.5" :class="d.rackInput" />
                    </label>
                    <button
                        v-if="rackFill.weightsG.length"
                        type="button"
                        :class="d.rackFillButton"
                        @click="applyDropsetRackFill(block, setIndex - 1)"
                    >
                        Fill from rack ({{ rackFill.weightsG.length }})
                    </button>
                    <button v-else type="button" :class="d.rackFillButton" @click="applyRunTheRack(block, setIndex - 1)">
                        {{ d.rackFillLabel }}
                    </button>
                </div>
                <p v-if="rackFill.weightsG.length" class="mt-1 text-xs text-muted-foreground">
                    Uses your saved dumbbells between Start and End.
                    <span v-if="rackFill.truncated" class="text-destructive">Keeping the heaviest 20.</span>
                </p>
            </div>
        </template>
    </div>
</template>
