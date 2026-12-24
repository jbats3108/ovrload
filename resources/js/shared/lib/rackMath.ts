import { gramsToKg } from '@/lib/plateCalculator';

/**
 * Pure rack math shared by the routine editor and Play. `dumbbell_inventory`
 * stores ascending grams; these helpers convert to/from kg for display.
 */

/** Closest saved weight; ties go to the lighter one (dropsets run heavy → light). */
export function nearestRackWeightG(weightsG: number[], targetG: number): number | null {
    if (!Number.isFinite(targetG)) {
        return null;
    }

    let best: number | null = null;

    for (const weightG of weightsG) {
        if (!Number.isFinite(weightG)) {
            continue;
        }

        if (best === null) {
            best = weightG;
            continue;
        }

        const delta = Math.abs(weightG - targetG);
        const bestDelta = Math.abs(best - targetG);

        if (delta < bestDelta || (delta === bestDelta && weightG < best)) {
            best = weightG;
        }
    }

    return best;
}

export function isOnRack(weightsG: number[], weightKg: number | null | undefined): boolean {
    if (weightKg == null || !Number.isFinite(Number(weightKg))) {
        return true;
    }

    return weightsG.includes(Math.round(Number(weightKg) * 1000));
}

/** Nearest saved weight in kg, or null when there is nothing to suggest. */
export function nearestRackWeightKg(weightsG: number[], weightKg: number | null | undefined): number | null {
    if (weightKg == null || !Number.isFinite(Number(weightKg))) {
        return null;
    }

    const nearest = nearestRackWeightG(weightsG, Math.round(Number(weightKg) * 1000));

    return nearest === null ? null : gramsToKg(nearest);
}

/** Values that are not on the rack, in the order given. */
export function offRackWeightsKg(weightsG: number[], valuesKg: number[]): number[] {
    if (weightsG.length === 0) {
        return [];
    }

    return valuesKg.filter((value) => !isOnRack(weightsG, value));
}

/** Maps each value to its nearest rack weight, dropping repeated neighbours. */
export function snapWeightsToRack(weightsG: number[], valuesKg: number[]): number[] {
    const snapped: number[] = [];

    for (const value of valuesKg) {
        const nearest = nearestRackWeightKg(weightsG, value);

        if (nearest === null) {
            snapped.push(value);
            continue;
        }

        if (snapped[snapped.length - 1] === nearest) {
            continue;
        }

        snapped.push(nearest);
    }

    return snapped;
}
