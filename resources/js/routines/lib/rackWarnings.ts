import { nearestRackWeightKg } from '@/shared/lib/rackMath';

/**
 * The routine editor's rack hint text. Warnings only — the rack never blocks a
 * save (the user may train elsewhere, or on adjustable dumbbells). The maths
 * lives in `@/shared/lib/rackMath` so Play can reuse it.
 */

/**
 * Hint for a dumbbell weight that is not on the saved rack; null when it is on
 * the rack, the rack is empty, the lift is not a dumbbell, or there is no value.
 */
export function rackHintFor(
    weightsG: number[],
    weightKg: number | null | undefined,
    equipment: string | null | undefined,
): string | null {
    if (equipment !== 'dumbbell' || weightsG.length === 0) {
        return null;
    }

    if (weightKg == null || !Number.isFinite(Number(weightKg)) || Number(weightKg) <= 0) {
        return null;
    }

    const nearest = nearestRackWeightKg(weightsG, weightKg);

    if (nearest === null || nearest === Number(weightKg)) {
        return null;
    }

    return `Not on your rack — nearest ${nearest} kg.`;
}
