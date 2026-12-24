import { rackHintFor } from '@/routines/lib/rackWarnings';
import { describe, expect, it } from 'vitest';

const RACK = [10_000, 12_500, 15_000, 20_000, 25_000];

describe('rackHintFor', () => {
    it('names the nearest weight for an off-rack dumbbell', () => {
        expect(rackHintFor(RACK, 13, 'dumbbell')).toBe('Not on your rack — nearest 12.5 kg.');
    });

    it('stays quiet when there is nothing useful to say', () => {
        expect(rackHintFor(RACK, 12.5, 'dumbbell')).toBeNull();
        expect(rackHintFor(RACK, 13, 'barbell')).toBeNull();
        expect(rackHintFor(RACK, 13, null)).toBeNull();
        expect(rackHintFor([], 13, 'dumbbell')).toBeNull();
        expect(rackHintFor(RACK, null, 'dumbbell')).toBeNull();
        expect(rackHintFor(RACK, 0, 'dumbbell')).toBeNull();
    });
});
