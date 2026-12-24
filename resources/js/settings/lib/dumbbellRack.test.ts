import {
    expandRackRanges,
    formatRackWeightKg,
    MAX_RACK_WEIGHT_G,
    MAX_RACK_WEIGHTS,
    parseWeightInputToG,
    RACK_PRESETS,
    rangeError,
    type RackRange,
} from '@/settings/lib/dumbbellRack';
import { describe, expect, it } from 'vitest';

const range = (startKg: number, endKg: number, stepKg: number): RackRange => ({
    start_g: startKg * 1000,
    end_g: endKg * 1000,
    step_g: stepKg * 1000,
});

describe('dumbbellRack', () => {
    it('expands a fixed-step rack in ascending grams', () => {
        expect(expandRackRanges([range(5, 10, 2.5)])).toEqual([5000, 7500, 10_000]);
    });

    it('merges overlapping ranges without duplicates', () => {
        expect(expandRackRanges([range(0.5, 5, 0.5), range(1, 10, 1), range(5, 50, 2.5)]).slice(0, 8)).toEqual([
            500, 1000, 1500, 2000, 2500, 3000, 3500, 4000,
        ]);

        const all = expandRackRanges([range(0.5, 5, 0.5), range(1, 10, 1), range(5, 50, 2.5)]);

        expect(all).toContain(5000);
        expect(all).toContain(50_000);
        expect(new Set(all).size).toBe(all.length);
        expect(all).toEqual([...all].sort((a, b) => a - b));
    });

    it('stops on the last grid point at or below the end', () => {
        // 5 → 10 in 3 kg steps lands on 5 and 8, not 11.
        expect(expandRackRanges([range(5, 10, 3)])).toEqual([5000, 8000]);
    });

    it('skips invalid ranges instead of throwing', () => {
        expect(expandRackRanges([range(10, 5, 2.5)])).toEqual([]);
        expect(expandRackRanges([range(5, 10, 0.1)])).toEqual([]);
    });

    it('flags empty and invalid ranges', () => {
        expect(rangeError({ start_g: 0, end_g: 0, step_g: 0 })).toContain('Fill in');
        expect(rangeError(range(10, 5, 2.5))).toContain('End must be at least the start');
        expect(rangeError(range(5, 10, 0.1))).toContain('Step must be at least');
        expect(rangeError({ start_g: -1000, end_g: 10_000, step_g: 2500 })).toContain('between');
        expect(rangeError(range(5, 50, 2.5))).toBeNull();
    });

    it('keeps every preset inside the save limit', () => {
        for (const preset of RACK_PRESETS) {
            const weights = expandRackRanges(preset.ranges);

            expect(weights.length).toBeGreaterThan(0);
            expect(weights.length).toBeLessThanOrEqual(MAX_RACK_WEIGHTS);
            expect(weights.every((gram) => gram > 0 && gram <= MAX_RACK_WEIGHT_G)).toBe(true);
        }
    });

    it('formats grams as kg without trailing zeroes', () => {
        expect(formatRackWeightKg(500)).toBe('0.5');
        expect(formatRackWeightKg(2500)).toBe('2.5');
        expect(formatRackWeightKg(30_000)).toBe('30');
    });

    it('parses a typed single weight', () => {
        expect(parseWeightInputToG(2.5)).toBe(2500);
        expect(parseWeightInputToG('42')).toBe(42_000);
        expect(parseWeightInputToG('')).toBeNull();
        expect(parseWeightInputToG(0)).toBeNull();
        expect(parseWeightInputToG(101)).toBeNull();
    });
});
