<script setup lang="ts">
import type { DumbbellGuide } from '@/workouts/lib/dumbbells';
import { computed } from 'vue';

const {
    guide,
    offRackSegments = [],
    weightUnit,
    label = 'Dumbbells',
} = defineProps<{
    guide: DumbbellGuide;
    offRackSegments?: number[];
    weightUnit: string;
    label?: string;
}>();

defineEmits<{
    applyNearest: [];
}>();

const nearestLabel = computed(() => (guide.nearestKg == null ? null : `${guide.nearestKg}${weightUnit}`));
</script>

<template>
    <div data-testid="dumbbell-guide" class="rounded-xl border border-border bg-card/60 px-4 py-4 text-center">
        <p class="text-xs tracking-wide text-muted-foreground uppercase">{{ label }}</p>
        <p class="mt-2 font-mono text-lg text-foreground">{{ guide.weightKg }}{{ weightUnit }}</p>
        <p v-if="!guide.onRack && nearestLabel" class="mt-2 text-sm text-muted-foreground">Nearest on your rack: {{ nearestLabel }}</p>
        <p v-if="offRackSegments.length" class="mt-1 text-sm text-muted-foreground">
            {{ offRackSegments.length }} segment{{ offRackSegments.length === 1 ? '' : 's' }} off your rack ({{ offRackSegments.join(', ')
            }}{{ weightUnit }})
        </p>
        <div v-if="!guide.onRack && nearestLabel" class="mt-3 flex flex-wrap items-center justify-center gap-2">
            <button
                type="button"
                class="rounded-full border border-primary/40 bg-primary/10 px-4 py-2 text-sm font-medium text-primary"
                @click="$emit('applyNearest')"
            >
                Use nearest
            </button>
        </div>
    </div>
</template>
