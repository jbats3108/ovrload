import { buildWorkoutSummary } from '@/workouts/lib/workoutSummary';
import type { PlayerBlock, PlayerSet, WorkoutPayload } from '@/workouts/types';
import { describe, expect, it } from 'vitest';

const makeSet = (overrides: Partial<PlayerSet> & Pick<PlayerSet, 'id'>): PlayerSet => ({
    workout_block_exercise_id: 1,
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

const makeWorkout = (blocks: PlayerBlock[], overrides: Partial<WorkoutPayload> = {}): WorkoutPayload => ({
    id: '01HXYZ',
    routine_name: 'Barbell Strength',
    mode: 'standard',
    progression_style: 'straight_sets',
    progressive_mid_block: 'ask',
    status: 'finished',
    weight_unit: 'kg',
    started_at: '2026-05-04T10:00:00+00:00',
    finished_at: '2026-05-04T11:00:00+00:00',
    blocks,
    ...overrides,
});

describe('buildWorkoutSummary', () => {
    it('heads with the routine, date and duration', () => {
        const workout = makeWorkout([makeBlock({ id: 1, sets: [makeSet({ id: 1 })] })]);
        const [heading] = buildWorkoutSummary(workout).split('\n');

        expect(heading).toContain('Barbell Strength');
        expect(heading).toContain('60 min');
    });

    it('omits the duration when there is no usable window', () => {
        const workout = makeWorkout([makeBlock({ id: 1, sets: [makeSet({ id: 1 })] })], {
            started_at: null,
            finished_at: null,
        });

        expect(buildWorkoutSummary(workout).split('\n')[0]).toBe('Barbell Strength');
    });

    it('lists warm-ups collapsed and working sets with their rest', () => {
        const block = makeBlock({
            id: 1,
            sets: [
                makeSet({ id: 1, group_type: 'warm_up', logged_reps: 5, logged_weight_kg: 40 }),
                makeSet({ id: 2, group_type: 'warm_up', set_index: 1, logged_reps: 3, logged_weight_kg: 60 }),
                makeSet({ id: 3, set_index: 0, logged_reps: 5, logged_weight_kg: 100 }),
                makeSet({ id: 4, set_index: 1, logged_reps: 5, logged_weight_kg: 100 }),
            ],
        });

        const summary = buildWorkoutSummary(makeWorkout([block]));

        expect(summary).toContain('Bench Press');
        expect(summary).toContain('Warm-up: 5 × 40kg · 3 × 60kg');
        expect(summary).toContain('5 × 100kg · 5 × 100kg (rest 120s)');
    });

    it('formats a dropset with arrow separators', () => {
        const block = makeBlock({
            id: 1,
            sets: [
                makeSet({
                    id: 1,
                    logged_reps: 10,
                    is_dropset: true,
                    logged_weight_kg: null,
                    segments: [
                        { position: 1, weight_kg: 100 },
                        { position: 2, weight_kg: 80 },
                        { position: 3, weight_kg: 60 },
                    ],
                }),
            ],
        });

        expect(buildWorkoutSummary(makeWorkout([block]))).toContain('10 × 100kg → 80kg → 60kg');
    });

    it('formats timed sets with notes and bodyweight work', () => {
        const timed = makeBlock({
            id: 1,
            sets: [
                makeSet({
                    id: 1,
                    exercise_name: 'Plank',
                    prescription_mode: 'duration',
                    logged_duration_seconds: 60,
                    logged_reps: null,
                    target_reps: null,
                    logged_weight_kg: null,
                    target_weight_kg: null,
                    note: 'hips high',
                }),
            ],
        });
        const bodyweight = makeBlock({
            id: 2,
            position: 2,
            sets: [makeSet({ id: 2, exercise_name: 'Push-Up', logged_reps: 20, logged_weight_kg: 0 })],
        });

        const summary = buildWorkoutSummary(makeWorkout([timed, bodyweight]));

        expect(summary).toContain('60s — hips high');
        expect(summary).toContain('20 reps');
    });

    it('names each exercise in a superset and marks skipped sets', () => {
        const block = makeBlock({
            id: 1,
            is_superset: true,
            exercises: [
                {
                    id: 1,
                    name: 'Press',
                    working_weight_kg: 50,
                    prescribed_reps: 8,
                    achievement_floor: null,
                    progression_target: null,
                    position: 1,
                },
                {
                    id: 2,
                    name: 'Row',
                    working_weight_kg: 60,
                    prescribed_reps: 10,
                    achievement_floor: null,
                    progression_target: null,
                    position: 2,
                },
            ],
            sets: [
                makeSet({ id: 1, workout_block_exercise_id: 1, exercise_name: 'Press', logged_reps: 8, logged_weight_kg: 50 }),
                makeSet({ id: 2, workout_block_exercise_id: 2, exercise_name: 'Row', is_skipped: true }),
            ],
        });

        const summary = buildWorkoutSummary(makeWorkout([block]));

        expect(summary).toContain('Press / Row');
        expect(summary).toContain('Press: 8 × 50kg');
        expect(summary).toContain('Row: skipped');
    });

    it('labels a circuit block and returns empty when nothing is complete', () => {
        const circuit = makeBlock({
            id: 1,
            type: 'circuit',
            exercises: [
                {
                    id: 1,
                    name: 'Squat',
                    working_weight_kg: 20,
                    prescribed_reps: 12,
                    achievement_floor: null,
                    progression_target: null,
                    position: 1,
                },
                {
                    id: 2,
                    name: 'Push-Up',
                    working_weight_kg: 0,
                    prescribed_reps: 15,
                    achievement_floor: null,
                    progression_target: null,
                    position: 2,
                },
            ],
            sets: [
                makeSet({ id: 1, workout_block_exercise_id: 1, exercise_name: 'Squat', logged_reps: 12, logged_weight_kg: 20 }),
                makeSet({ id: 2, workout_block_exercise_id: 2, exercise_name: 'Push-Up', logged_reps: 15, logged_weight_kg: 0 }),
            ],
        });

        expect(buildWorkoutSummary(makeWorkout([circuit]))).toContain('(circuit)');

        const empty = makeBlock({ id: 3, sets: [makeSet({ id: 9, completed: false })] });

        expect(buildWorkoutSummary(makeWorkout([empty]))).toBe('');
    });
});
