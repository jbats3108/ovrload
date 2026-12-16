import { activeSecondsFor, buildFitTimeline, RECORD_SAMPLE_SECONDS, restSecondsFor } from '@/workouts/lib/fitTimeline';
import type { PlayerBlock, PlayerSet, WorkoutPayload } from '@/workouts/types';
import { describe, expect, it } from 'vitest';

const WORKOUT_START = Date.parse('2026-05-04T10:00:00+00:00');

const makeSet = (overrides: Partial<PlayerSet> & Pick<PlayerSet, 'id'>): PlayerSet => ({
    workout_block_exercise_id: overrides.workout_block_exercise_id ?? 1,
    exercise_name: 'Bench Press',
    equipment: 'barbell',
    set_index: 0,
    group_type: 'working',
    target_weight_kg: 100,
    target_reps: 5,
    logged_weight_kg: 100,
    plate_stack: null,
    logged_reps: 5,
    completed: true,
    rest_seconds: 120,
    has_setup_after: false,
    is_dropset: false,
    segments: [],
    completed_at: null,
    is_skipped: false,
    ...overrides,
});

const makeBlock = (overrides: Partial<PlayerBlock> & Pick<PlayerBlock, 'id'>): PlayerBlock => ({
    position: overrides.id,
    is_superset: false,
    is_ad_hoc: false,
    is_parked: false,
    has_setup_after: false,
    has_setup_after_warm_up: false,
    exercises: [
        {
            id: 1,
            name: 'Bench Press',
            working_weight_kg: 100,
            prescribed_reps: 5,
            achievement_floor: null,
            progression_target: null,
            position: 1,
        },
    ],
    sets: [],
    type: 'single',
    ...overrides,
});

const makeWorkout = (overrides: Partial<WorkoutPayload> = {}): WorkoutPayload => ({
    id: '01HXYZ',
    routine_name: 'Barbell Strength',
    mode: 'standard',
    progression_style: 'straight_sets',
    progressive_mid_block: 'ask',
    status: 'finished',
    weight_unit: 'kg',
    started_at: new Date(WORKOUT_START).toISOString(),
    finished_at: new Date(WORKOUT_START + 20 * 60_000).toISOString(),
    blocks: [],
    ...overrides,
});

const at = (offsetMs: number): string => new Date(WORKOUT_START + offsetMs).toISOString();
const minutes = (count: number): number => count * 60_000;

describe('activeSecondsFor', () => {
    it('derives reps at three seconds per rep', () => {
        expect(activeSecondsFor(makeSet({ id: 1, logged_reps: 10 }))).toBe(30);
    });

    it('clamps very short and very long rep sets', () => {
        expect(activeSecondsFor(makeSet({ id: 1, logged_reps: 1 }))).toBe(20);
        expect(activeSecondsFor(makeSet({ id: 1, logged_reps: 60 }))).toBe(120);
    });

    it('uses the logged duration for timed sets', () => {
        expect(activeSecondsFor(makeSet({ id: 1, prescription_mode: 'duration', logged_duration_seconds: 45 }))).toBe(45);
    });

    it('falls back to the target duration, then 30s', () => {
        expect(activeSecondsFor(makeSet({ id: 1, prescription_mode: 'duration', target_duration_seconds: 60 }))).toBe(60);
        expect(activeSecondsFor(makeSet({ id: 1, prescription_mode: 'duration' }))).toBe(30);
    });

    it('treats warm-ups as a flat 30 seconds', () => {
        expect(activeSecondsFor(makeSet({ id: 1, group_type: 'warm_up', logged_reps: 20 }))).toBe(30);
    });

    it('lengthens a dropset by its segment count', () => {
        const dropset = makeSet({
            id: 1,
            is_dropset: true,
            logged_reps: 10,
            segments: [
                { position: 1, weight_kg: 100 },
                { position: 2, weight_kg: 80 },
                { position: 3, weight_kg: 60 },
            ],
        });

        expect(activeSecondsFor(dropset)).toBe(90);
    });
});

describe('restSecondsFor', () => {
    it('uses the prescribed rest when there is no next set', () => {
        expect(restSecondsFor(makeSet({ id: 1 }), null, WORKOUT_START)).toBe(120);
    });

    it('prefers the prescribed rest when the real gap is longer', () => {
        expect(restSecondsFor(makeSet({ id: 1 }), WORKOUT_START + 300_000, WORKOUT_START)).toBe(120);
    });

    it('never exceeds the real gap', () => {
        expect(restSecondsFor(makeSet({ id: 1, rest_seconds: 300 }), WORKOUT_START + 60_000, WORKOUT_START)).toBe(60);
    });

    it('uses the gap when no rest was prescribed', () => {
        expect(restSecondsFor(makeSet({ id: 1, rest_seconds: 0 }), WORKOUT_START + 90_000, WORKOUT_START)).toBe(90);
    });

    it('caps a huge gap at ten minutes', () => {
        expect(restSecondsFor(makeSet({ id: 1, rest_seconds: 0 }), WORKOUT_START + 3_600_000, WORKOUT_START)).toBe(600);
    });

    it('falls back to the prescription when the gap is negative', () => {
        expect(restSecondsFor(makeSet({ id: 1 }), WORKOUT_START - 60_000, WORKOUT_START)).toBe(120);
    });
});

describe('buildFitTimeline', () => {
    it('orders sets by their logged timestamps and builds active/rest steps', () => {
        const late = makeSet({ id: 2, set_index: 1, completed_at: at(minutes(5)) });
        const early = makeSet({ id: 1, set_index: 0, completed_at: at(0) });
        const block = makeBlock({ id: 10, sets: [late, early] });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [block] }));

        expect(timeline.steps.filter((step) => step.kind === 'active').map((step) => step.set?.id)).toEqual([1, 2]);
        expect(timeline.steps.some((step) => step.kind === 'rest')).toBe(true);
        expect(timeline.isReconstructedWindow).toBe(false);
    });

    it('ignores skipped and incomplete sets', () => {
        const block = makeBlock({
            id: 10,
            sets: [
                makeSet({ id: 1, completed_at: at(0) }),
                makeSet({ id: 2, set_index: 1, is_skipped: true, completed_at: at(0) }),
                makeSet({ id: 3, set_index: 2, completed: false, completed_at: null }),
            ],
        });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [block] }));

        expect(timeline.steps.filter((step) => step.kind === 'active')).toHaveLength(1);
    });

    it('samples records every 5 seconds across the whole window', () => {
        const block = makeBlock({ id: 10, sets: [makeSet({ id: 1, completed_at: at(0) })] });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [block] }));

        expect(timeline.records[0]?.timestampMs).toBe(WORKOUT_START);
        expect(timeline.records[timeline.records.length - 1]?.timestampMs).toBe(timeline.endMs);
        expect(timeline.records.length).toBe(timeline.elapsedSeconds / RECORD_SAMPLE_SECONDS + 1);
        expect(timeline.records.every((record) => record.heartRate >= 85 && record.heartRate <= 190)).toBe(true);
        expect(timeline.maxHeartRate).toBeGreaterThanOrEqual(timeline.avgHeartRate);
    });

    it('raises heart rate through a working set and lowers it afterwards', () => {
        const block = makeBlock({
            id: 10,
            sets: [makeSet({ id: 1, completed_at: at(0) }), makeSet({ id: 2, set_index: 1, completed_at: at(minutes(5)) })],
        });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [block] }));
        const peak = Math.max(...timeline.records.map((record) => record.heartRate));
        const trough = Math.min(...timeline.records.map((record) => record.heartRate));

        expect(peak).toBeGreaterThan(120);
        expect(trough).toBeLessThan(peak);
    });

    it('walks sets in snapshot order when timestamps are absent', () => {
        const warmUp = makeSet({ id: 1, group_type: 'warm_up', set_index: 0, completed_at: null });
        const workingA = makeSet({ id: 2, workout_block_exercise_id: 1, set_index: 0, completed_at: null });
        const workingB = makeSet({ id: 3, workout_block_exercise_id: 2, set_index: 0, completed_at: null });
        const block = makeBlock({ id: 10, is_superset: true, sets: [workingA, workingB, warmUp] });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [block] }));

        expect(timeline.steps.filter((step) => step.kind === 'active').map((step) => step.set?.id)).toEqual([1, 2, 3]);
    });

    it('synthesises a window for a historical workout that starts and finishes at once', () => {
        const stamp = at(0);
        const block = makeBlock({ id: 10, sets: [makeSet({ id: 1, completed_at: stamp })] });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [block], started_at: stamp, finished_at: stamp }));

        expect(timeline.isReconstructedWindow).toBe(true);
        expect(timeline.elapsedSeconds).toBeGreaterThan(0);
        expect(timeline.endMs).toBeGreaterThan(timeline.startMs);
    });

    it('fills the tail of a real window and caps a runaway window', () => {
        const block = makeBlock({ id: 10, sets: [makeSet({ id: 1, completed_at: at(0) })] });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [block], finished_at: at(minutes(600)) }));

        expect(timeline.elapsedSeconds).toBeGreaterThan(90 * 60);
        expect(timeline.elapsedSeconds).toBeLessThanOrEqual(91 * 60);
    });

    it('reports active seconds separately from elapsed seconds', () => {
        const block = makeBlock({
            id: 10,
            sets: [
                makeSet({ id: 1, logged_reps: 10, completed_at: at(0) }),
                makeSet({ id: 2, set_index: 1, logged_reps: 10, completed_at: at(minutes(2)) }),
            ],
        });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [block] }));

        expect(timeline.activeSeconds).toBe(60);
        expect(timeline.elapsedSeconds).toBeGreaterThan(timeline.activeSeconds);
    });

    it('builds one lap per block and ends the last lap at the window end', () => {
        const first = makeBlock({ id: 10, sets: [makeSet({ id: 1, completed_at: at(0) })] });
        const second = makeBlock({ id: 20, position: 2, sets: [makeSet({ id: 2, completed_at: at(minutes(4)) })] });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [first, second] }));

        expect(timeline.laps.map((lap) => lap.blockId)).toEqual([10, 20]);
        expect(timeline.laps[1]?.endMs).toBe(timeline.endMs);
    });

    it('inserts a setup step between blocks when the block plans one', () => {
        const first = makeBlock({ id: 10, has_setup_after: true, sets: [makeSet({ id: 1, completed_at: at(0) })] });
        const second = makeBlock({ id: 20, position: 2, sets: [makeSet({ id: 2, completed_at: at(minutes(6)) })] });

        const timeline = buildFitTimeline(makeWorkout({ blocks: [first, second] }));

        expect(timeline.steps.some((step) => step.kind === 'setup')).toBe(true);
    });

    it('returns an idle-only timeline for a workout with no completed sets', () => {
        const timeline = buildFitTimeline(makeWorkout({ blocks: [makeBlock({ id: 10 })] }));

        expect(timeline.steps.filter((step) => step.kind === 'active')).toHaveLength(0);
        expect(timeline.records.length).toBeGreaterThan(0);
        expect(timeline.activeSeconds).toBe(0);
        expect(timeline.laps).toHaveLength(0);
    });
});
