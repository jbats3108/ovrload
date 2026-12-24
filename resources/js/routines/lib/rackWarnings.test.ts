import { isOnRack, nearestRackWeightG, nearestRackWeightKg, offRackWeightsKg, rackHintFor, snapWeightsToRack } from '@/routines/lib/rackWarnings';
import { describe, expect, it } from 'vitest';

const RACK = [10_000, 12_500, 15_000, 20_000, 25_000];

describe('rackWarnings', () => {
    it('picks the closest rack weight and prefers the lighter on a tie', () => {
        expect(nearestRackWeightG(RACK, 14_000)).toBe(15_000);
        expect(nearestRackWeightG(RACK, 11_250)).toBe(10_000);
        expect(nearestRackWeightG(RACK, 60_000)).toBe(25_000);
        expect(nearestRackWeightG([], 10_000)).toBeNull();
        expect(nearestRackWeightG(RACK, Number.NaN)).toBeNull();
    });

    it('knows what is on the rack', () => {
        expect(isOnRack(RACK, 12.5)).toBe(true);
        expect(isOnRack(RACK, 13)).toBe(false);
        expect(isOnRack(RACK, null)).toBe(true);
    });

    it('only hints for dumbbell lifts with a saved rack', () => {
        expect(rackHintFor(RACK, 13, 'dumbbell')).toBe('Not on your rack — nearest 12.5 kg.');
        expect(rackHintFor(RACK, 12.5, 'dumbbell')).toBeNull();
        expect(rackHintFor(RACK, 13, 'barbell')).toBeNull();
        expect(rackHintFor([], 13, 'dumbbell')).toBeNull();
        expect(rackHintFor(RACK, null, 'dumbbell')).toBeNull();
        expect(rackHintFor(RACK, 0, 'dumbbell')).toBeNull();
    });

    it('reports the nearest weight in kg', () => {
        expect(nearestRackWeightKg(RACK, 13)).toBe(12.5);
        expect(nearestRackWeightKg(RACK, null)).toBeNull();
    });

    it('lists the segments that are not on the rack', () => {
        expect(offRackWeightsKg(RACK, [25, 22.5, 17.5])).toEqual([22.5, 17.5]);
        expect(offRackWeightsKg([], [25])).toEqual([]);
    });

    it('snaps weights to the rack and collapses the collapsed neighbours', () => {
        expect(snapWeightsToRack(RACK, [24, 21, 11])).toEqual([25, 20, 10]);
        // 13 and 13.5 both snap to 12.5 → one segment, not two.
        expect(snapWeightsToRack(RACK, [13, 13.5, 11])).toEqual([12.5, 10]);
        expect(snapWeightsToRack([], [13, 11])).toEqual([13, 11]);
    });
});
