import { dumbbellGuideFor, offRackSegmentsFor } from '@/workouts/lib/dumbbells';
import { describe, expect, it } from 'vitest';

const RACK = [10_000, 12_500, 15_000, 20_000];

describe('dumbbellGuideFor', () => {
    it('guides a dumbbell set that is off the rack', () => {
        expect(dumbbellGuideFor(RACK, 'dumbbell', 13)).toEqual({
            weightKg: 13,
            nearestKg: 12.5,
            onRack: false,
        });
    });

    it('reports an on-rack weight as on-rack', () => {
        expect(dumbbellGuideFor(RACK, 'dumbbell', 12.5)).toEqual({ weightKg: 12.5, nearestKg: 12.5, onRack: true });
    });

    it('has nothing to say for barbells, empty racks, or missing weights', () => {
        expect(dumbbellGuideFor(RACK, 'barbell', 13)).toBeNull();
        expect(dumbbellGuideFor([], 'dumbbell', 13)).toBeNull();
        expect(dumbbellGuideFor(RACK, 'dumbbell', null)).toBeNull();
        expect(dumbbellGuideFor(RACK, 'dumbbell', 0)).toBeNull();
        expect(dumbbellGuideFor(RACK, null, 13)).toBeNull();
    });
});

describe('offRackSegmentsFor', () => {
    it('lists dropset segments missing from the rack', () => {
        expect(offRackSegmentsFor(RACK, 'dumbbell', [20, 17.5, 15])).toEqual([17.5]);
    });

    it('ignores non-dropsets and other equipment', () => {
        expect(offRackSegmentsFor(RACK, 'dumbbell', [20])).toEqual([]);
        expect(offRackSegmentsFor(RACK, 'barbell', [20, 17.5])).toEqual([]);
        expect(offRackSegmentsFor([], 'dumbbell', [20, 17.5])).toEqual([]);
    });
});
