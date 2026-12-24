import { isOnRack, nearestRackWeightKg, offRackWeightsKg } from '@/shared/lib/rackMath';

/**
 * Play-side rack guidance for dumbbell sets: which saved weight is closest, and
 * which dropset segments are off the rack. Advisory only — logging stays free-form.
 */
export type DumbbellGuide = {
    weightKg: number;
    nearestKg: number | null;
    onRack: boolean;
};

/** Guide for one set's planned weight; null when it is not a rack-tracked dumbbell. */
export function dumbbellGuideFor(
    weightsG: number[],
    equipment: string | null | undefined,
    weightKg: number | null | undefined,
): DumbbellGuide | null {
    if (equipment !== 'dumbbell' || weightsG.length === 0) {
        return null;
    }

    if (weightKg == null || !Number.isFinite(Number(weightKg)) || Number(weightKg) <= 0) {
        return null;
    }

    const kg = Number(weightKg);

    return {
        weightKg: kg,
        nearestKg: nearestRackWeightKg(weightsG, kg),
        onRack: isOnRack(weightsG, kg),
    };
}

/** Dropset segments that are not on the saved rack, in the order given. */
export function offRackSegmentsFor(weightsG: number[], equipment: string | null | undefined, segmentsKg: number[]): number[] {
    if (equipment !== 'dumbbell' || weightsG.length === 0 || segmentsKg.length < 2) {
        return [];
    }

    return offRackWeightsKg(weightsG, segmentsKg);
}
