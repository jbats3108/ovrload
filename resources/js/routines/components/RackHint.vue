<script setup lang="ts">
import { nearestRackWeightKg } from '@/shared/lib/rackMath';
import { rackHintFor } from '@/routines/lib/rackWarnings';
import { computed } from 'vue';

const {
    weightsG,
    weightKg,
    equipment = null,
    variant = 'desktop',
} = defineProps<{
    weightsG: number[];
    weightKg: number | null | undefined;
    equipment?: string | null;
    variant?: 'desktop' | 'mobile';
}>();

const emit = defineEmits<{
    apply: [kg: number];
}>();

const hint = computed(() => rackHintFor(weightsG, weightKg, equipment));
const nearestKg = computed(() => nearestRackWeightKg(weightsG, weightKg));
</script>

<template>
    <p
        v-if="hint"
        data-testid="rack-hint"
        :class="
            variant === 'mobile' ? 'mt-1 text-xs text-muted-foreground' : 'mt-1 max-w-32 font-mono text-[10px] leading-tight text-muted-foreground'
        "
    >
        {{ hint }}
        <button v-if="nearestKg !== null" type="button" class="text-primary underline-offset-2 hover:underline" @click="emit('apply', nearestKg)">
            Use nearest
        </button>
    </p>
</template>
