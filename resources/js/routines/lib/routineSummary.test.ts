import {
    blockTitle,
    deloadLabel,
    dropsetLabel,
    formatKg,
    formatPrescription,
    hasDeload,
    warmUpStepLabel,
    warmUpStepLoad,
} from '@/routines/lib/routineSummary';
import type { RoutineSummaryBlock, RoutineSummaryDropset, RoutineSummaryExercise, RoutineSummaryWarmUpStep } from '@/routines/types';
import { describe, expect, it } from 'vitest';

const exercise = (overrides: Partial<RoutineSummaryExercise> = {}): RoutineSummaryExercise => ({
    position: 1,
    exercise_id: 1,
    name: 'Bench Press',
    is_timed: false,
    working_weight_kg: 100,
    prescribed_reps: 6,
    prescribed_duration_seconds: null,
    note: null,
    deload_weight_factor: 0.5,
    deload_reps_factor: 0.5,
    deload_alternate_name: null,
    deload_alternate_weight_kg: null,
    deload_alternate_note: null,
    ...overrides,
});

const block = (overrides: Partial<RoutineSummaryBlock> = {}): RoutineSummaryBlock => ({
    position: 1,
    type: 'single',
    has_setup_after: false,
    has_setup_after_warm_up: false,
    stage_rest_seconds: null,
    exercises: [exercise()],
    working: { set_count: 3, rest_seconds: 120, dropsets: [] },
    warm_up: null,
    ...overrides,
});

describe('routineSummary', () => {
    it('formats prescriptions for rep and timed exercises', () => {
        expect(formatPrescription(exercise())).toBe('6 reps');
        expect(formatPrescription(exercise({ is_timed: true, prescribed_reps: null, prescribed_duration_seconds: 40 }))).toBe('40s');
    });

    it('formats warm-up step labels per mode', () => {
        expect(warmUpStepLabel({ mode: 'bar', reps: 10, percent: null, load_kg: 20, has_setup_after: false })).toBe('bar×10');
        expect(warmUpStepLabel({ mode: 'percent', reps: 5, percent: 50, load_kg: 50, has_setup_after: false })).toBe('50%×5');
        expect(warmUpStepLabel({ mode: 'fixed', reps: 5, percent: null, load_kg: 60, has_setup_after: false })).toBe('60kg×5');
    });

    it('shows a warm-up load only when the server resolved one', () => {
        const resolved: RoutineSummaryWarmUpStep = { mode: 'percent', reps: 5, percent: 50, load_kg: 50, has_setup_after: false };
        expect(warmUpStepLoad(resolved)).toBe('50kg');
        expect(warmUpStepLoad({ ...resolved, load_kg: null })).toBeNull();
    });

    it('titles blocks by exercise names', () => {
        expect(blockTitle(block())).toBe('Bench Press');
        expect(blockTitle(block({ position: 2, exercises: [] }))).toBe('Exercise 2');
        expect(
            blockTitle(
                block({
                    type: 'superset',
                    exercises: [exercise({ position: 2, name: 'Row' }), exercise({ position: 1, name: 'Bench Press' })],
                }),
            ),
        ).toBe('Bench Press / Row');
        expect(
            blockTitle(
                block({
                    type: 'circuit',
                    exercises: [exercise({ position: 1, name: 'A' }), exercise({ position: 2, name: 'B' })],
                }),
            ),
        ).toBe('A · B');
    });

    it('formats dropset weight ladders', () => {
        const dropset: RoutineSummaryDropset = { set_index: 2, segments: [{ weight_kg: 80 }, { weight_kg: 60 }] };
        expect(dropsetLabel(dropset)).toBe('80 → 60');
    });

    it('detects non-default deload recipes', () => {
        expect(hasDeload(exercise())).toBe(false);
        expect(hasDeload(exercise({ deload_weight_factor: 0.6 }))).toBe(true);
        expect(hasDeload(exercise({ deload_reps_factor: 0.7 }))).toBe(true);
        expect(hasDeload(exercise({ deload_alternate_name: 'Machine Press' }))).toBe(true);
    });

    it('describes a deload recipe including the alternate lift', () => {
        expect(deloadLabel(exercise({ deload_weight_factor: 0.6, deload_reps_factor: 0.5 }))).toBe('0.6× weight · 0.5× reps');
        expect(deloadLabel(exercise({ deload_alternate_name: 'Machine Press', deload_alternate_weight_kg: 40 }))).toBe(
            '0.5× weight · 0.5× reps · Machine Press @ 40kg',
        );
    });

    it('trims kg values for display', () => {
        expect(formatKg(28.75)).toBe('28.75');
        expect(formatKg(100)).toBe('100');
        expect(formatKg(null)).toBe('—');
    });
});
