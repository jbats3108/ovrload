import { gramsToKg } from '@/lib/plateCalculator';

/**
 * A gym rack is entered as a few ranges but stored as a flat list of grams — the
 * ranges are an input convenience only (`docs/plan.md`).
 */
export type RackRange = {
    start_g: number;
    end_g: number;
    step_g: number;
};

export const MAX_RACK_WEIGHTS = 100;
export const MAX_RACK_WEIGHT_G = 100_000;
export const MIN_RACK_STEP_G = 250;

export type RackPreset = {
    label: string;
    ranges: RackRange[];
};

export const RACK_PRESETS: RackPreset[] = [
    {
        label: '2.5–50 kg in 2.5',
        ranges: [{ start_g: 2500, end_g: 50_000, step_g: 2500 }],
    },
    {
        label: '1 kg steps to 10, then 2.5',
        ranges: [
            { start_g: 1000, end_g: 10_000, step_g: 1000 },
            { start_g: 12_500, end_g: 50_000, step_g: 2500 },
        ],
    },
    {
        label: '1–10 kg in 1',
        ranges: [{ start_g: 1000, end_g: 10_000, step_g: 1000 }],
    },
];

export function rangeError(range: RackRange): string | null {
    const { start_g: start, end_g: end, step_g: step } = range;

    if (start === 0 && end === 0 && step === 0) {
        return 'Fill in start, end, and step.';
    }

    if (!Number.isFinite(start) || !Number.isFinite(end) || !Number.isFinite(step) || step < MIN_RACK_STEP_G) {
        return `Step must be at least ${gramsToKg(MIN_RACK_STEP_G)} kg.`;
    }

    if (start < 0 || end > MAX_RACK_WEIGHT_G) {
        return `Weights must be between 0 and ${gramsToKg(MAX_RACK_WEIGHT_G)} kg.`;
    }

    if (end < start) {
        return 'End must be at least the start.';
    }

    return null;
}

/** Ascending, de-duplicated grams for every valid range; invalid rows are skipped. */
export function expandRackRanges(ranges: RackRange[]): number[] {
    const grams = new Set<number>();

    for (const range of ranges) {
        if (rangeError(range) !== null) {
            continue;
        }

        const step = Math.round(range.step_g);
        const end = Math.round(range.end_g);

        for (let weight = Math.round(range.start_g); weight <= end; weight += step) {
            grams.add(weight);
        }
    }

    return [...grams].sort((a, b) => a - b);
}

export function formatRackWeightKg(weightG: number): string {
    return String(gramsToKg(weightG));
}

export function parseWeightInputToG(raw: string | number | null | undefined): number | null {
    const value = typeof raw === 'number' ? raw : Number(raw);

    if (!Number.isFinite(value) || value <= 0 || value * 1000 > MAX_RACK_WEIGHT_G) {
        return null;
    }

    return Math.round(value * 1000);
}
