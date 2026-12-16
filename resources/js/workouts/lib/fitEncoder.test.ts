import { encodeWorkoutFit, fitFileNameFor, serialNumberFor } from '@/workouts/lib/fitEncoder';
import type { PlayerBlock, PlayerSet, WorkoutPayload } from '@/workouts/types';
import { Decoder, Stream } from '@garmin/fitsdk';
import { describe, expect, it } from 'vitest';

const START = '2026-05-04T10:00:00+00:00';
const START_MS = Date.parse(START);
const at = (offsetMs: number): string => new Date(START_MS + offsetMs).toISOString();

const makeSet = (overrides: Partial<PlayerSet> & Pick<PlayerSet, 'id'>): PlayerSet => ({
    workout_block_exercise_id: 1,
    exercise_name: 'Barbell Bench Press',
    equipment: 'barbell',
    set_index: 0,
    group_type: 'working',
    target_weight_kg: 100,
    target_reps: 5,
    logged_weight_kg: 100,
    plate_stack: null,
    logged_reps: 5,
    completed: true,
    rest_seconds: 180,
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
            name: 'Barbell Bench Press',
            working_weight_kg: 100,
            prescribed_reps: 5,
            achievement_floor: null,
            progression_target: null,
            position: 1,
            primary_muscle_group_slug: 'chest',
        },
    ],
    sets: [],
    type: 'single',
    ...overrides,
});

const makeWorkout = (blocks: PlayerBlock[], overrides: Partial<WorkoutPayload> = {}): WorkoutPayload => ({
    id: '01HXYZABCDEFGHIJKLMNOPQRS',
    routine_name: 'Barbell Strength',
    mode: 'standard',
    progression_style: 'straight_sets',
    progressive_mid_block: 'ask',
    status: 'finished',
    weight_unit: 'kg',
    started_at: START,
    finished_at: at(10 * 60_000),
    blocks,
    ...overrides,
});

function decodeFit(bytes: Uint8Array) {
    const arrayBuffer = bytes.slice().buffer as ArrayBuffer;

    return new Decoder(Stream.fromArrayBuffer(arrayBuffer)).read();
}

/** Decoded dateTime fields are typed `number | Date`; assert on the Date form. */
function timestampMs(value: unknown): number | undefined {
    return value instanceof Date ? value.getTime() : undefined;
}

describe('serialNumberFor', () => {
    it('is stable per workout and never zero', () => {
        expect(serialNumberFor('01HXYZ')).toBe(serialNumberFor('01HXYZ'));
        expect(serialNumberFor('01HXYZ')).not.toBe(serialNumberFor('01HABC'));
        expect(serialNumberFor('')).toBeGreaterThan(0);
    });
});

describe('fitFileNameFor', () => {
    it('slugs the routine and stamps the finish time', () => {
        const name = fitFileNameFor(makeWorkout([]));

        expect(name).toMatch(/^ovrload-barbell-strength-\d{8}-\d{4}\.fit$/);
    });

    it('falls back to a generic name and now when there is no window', () => {
        const name = fitFileNameFor(makeWorkout([], { routine_name: '!!!', started_at: null, finished_at: null }));

        expect(name).toMatch(/^ovrload-workout-\d{8}-\d{4}\.fit$/);
    });
});

describe('encodeWorkoutFit', () => {
    it('encodes a decodable activity file with a clean CRC', async () => {
        const block = makeBlock({
            id: 10,
            sets: [makeSet({ id: 1, completed_at: at(0) }), makeSet({ id: 2, set_index: 1, completed_at: at(5 * 60_000) })],
        });

        const bytes = await encodeWorkoutFit(makeWorkout([block]));
        const { messages, errors } = decodeFit(bytes);

        expect(errors).toHaveLength(0);
        expect(Decoder.isFIT(Stream.fromArrayBuffer(bytes.slice().buffer as ArrayBuffer))).toBe(true);

        const fileId = messages.fileIdMesgs?.[0];
        expect(fileId?.type).toBe('activity');
        expect(fileId?.manufacturer).toBe('garmin');
        expect(fileId?.productName).toBe('OVRLOAD');
        expect(fileId?.serialNumber).toBe(serialNumberFor('01HXYZABCDEFGHIJKLMNOPQRS'));
        expect(timestampMs(fileId?.timeCreated)).toBe(START_MS);
        expect(messages.deviceInfoMesgs?.[0]?.productName).toBe('OVRLOAD');
    });

    it('writes a record stream that spans the workout window', async () => {
        const block = makeBlock({ id: 10, sets: [makeSet({ id: 1, completed_at: at(0) })] });

        const { messages } = decodeFit(await encodeWorkoutFit(makeWorkout([block])));
        const records = messages.recordMesgs ?? [];
        const lastRecord = records[records.length - 1];

        expect(records.length).toBeGreaterThan(10);
        expect(timestampMs(records[0]?.timestamp)).toBe(START_MS);
        expect(timestampMs(lastRecord?.timestamp)).toBe(Date.parse(at(10 * 60_000)));
        expect(records.every((record) => (record.heartRate ?? 0) >= 85 && (record.heartRate ?? 0) <= 190)).toBe(true);
    });

    it('writes active and rest sets with weight, reps and Garmin categories', async () => {
        const block = makeBlock({
            id: 10,
            sets: [
                makeSet({ id: 1, completed_at: at(0) }),
                makeSet({ id: 2, set_index: 1, logged_reps: 3, logged_weight_kg: 105, completed_at: at(5 * 60_000) }),
            ],
        });

        const { messages } = decodeFit(await encodeWorkoutFit(makeWorkout([block])));
        const sets = messages.setMesgs ?? [];
        const active = sets.filter((set) => set.setType === 'active');

        expect(active).toHaveLength(2);
        expect(active[0]?.repetitions).toBe(5);
        expect(active[0]?.weight).toBeCloseTo(100, 5);
        expect(active[0]?.weightDisplayUnit).toBe('kilogram');
        expect(active[0]?.category).toEqual(['benchPress']);
        expect(active[0]?.categorySubtype).toEqual([1]);
        expect(active[1]?.weight).toBeCloseTo(105, 5);
        expect(sets.some((set) => set.setType === 'rest')).toBe(true);
        expect(active[0]?.duration).toBeGreaterThan(0);
        expect(active[0]?.startTime).toBeInstanceOf(Date);
    });

    it('names each exercise once via exercise_title messages', async () => {
        const block = makeBlock({
            id: 10,
            sets: [makeSet({ id: 1, completed_at: at(0) }), makeSet({ id: 2, set_index: 1, completed_at: at(4 * 60_000) })],
        });

        const { messages } = decodeFit(await encodeWorkoutFit(makeWorkout([block])));
        const titles = messages.exerciseTitleMesgs ?? [];

        expect(titles).toHaveLength(1);
        expect(titles[0]?.exerciseCategory).toBe('benchPress');
        expect(titles[0]?.messageIndex).toBe(0);
        expect(messages.setMesgs?.[0]?.wktStepIndex).toBe(0);
    });

    it('writes one lap per block plus a strength_training session', async () => {
        const first = makeBlock({ id: 10, sets: [makeSet({ id: 1, completed_at: at(0) })] });
        const second = makeBlock({
            id: 20,
            position: 2,
            exercises: [
                {
                    id: 2,
                    name: 'Barbell Back Squat',
                    working_weight_kg: 140,
                    prescribed_reps: 5,
                    achievement_floor: null,
                    progression_target: null,
                    position: 1,
                    primary_muscle_group_slug: 'quads',
                },
            ],
            sets: [makeSet({ id: 2, workout_block_exercise_id: 2, completed_at: at(6 * 60_000) })],
        });

        const { messages } = decodeFit(await encodeWorkoutFit(makeWorkout([first, second])));
        const session = messages.sessionMesgs?.[0];
        const laps = messages.lapMesgs ?? [];

        expect(laps).toHaveLength(2);
        expect(session?.sport).toBe('training');
        expect(session?.subSport).toBe('strengthTraining');
        expect(session?.numLaps).toBe(2);
        expect(session?.totalElapsedTime).toBe(600);
        expect(session?.totalTimerTime).toBeGreaterThan(0);
        expect(session?.totalTimerTime).toBeLessThanOrEqual(600);
        expect(session?.avgHeartRate).toBeGreaterThan(0);
        expect(session?.maxHeartRate).toBeGreaterThanOrEqual(session?.avgHeartRate ?? 0);
        expect((messages.exerciseTitleMesgs ?? []).map((title) => title.exerciseCategory)).toEqual(['benchPress', 'squat']);
    });

    it('writes the activity summary and timer framing that Garmin requires', async () => {
        const block = makeBlock({ id: 10, sets: [makeSet({ id: 1, completed_at: at(0) })] });

        const { messages } = decodeFit(await encodeWorkoutFit(makeWorkout([block])));
        const activity = messages.activityMesgs?.[0];
        const session = messages.sessionMesgs?.[0];
        const timerEvents = (messages.eventMesgs ?? []).filter((event) => event.event === 'timer');

        expect(activity).toBeDefined();
        expect(activity?.numSessions).toBe(1);
        expect(activity?.type).toBe('manual');
        expect(activity?.event).toBe('activity');
        expect(activity?.eventType).toBe('stop');
        expect(activity?.totalTimerTime).toBe(session?.totalTimerTime);
        expect(timerEvents.map((event) => event.eventType)).toEqual(['start', 'stopAll']);
    });

    it('writes messages in protocol order with the activity summary last', async () => {
        const block = makeBlock({ id: 10, sets: [makeSet({ id: 1, completed_at: at(0) })] });
        const bytes = await encodeWorkoutFit(makeWorkout([block]));
        const order: number[] = [];

        new Decoder(Stream.fromArrayBuffer(bytes.slice().buffer as ArrayBuffer)).read({
            mesgListener: (mesgNum: number): void => {
                order.push(mesgNum);
            },
        });

        expect(order[0]).toBe(0); // file_id
        expect(order[1]).toBe(23); // device_info
        expect(order[2]).toBe(21); // event: timer start
        expect(order[order.length - 1]).toBe(34); // activity summary
        expect(order.indexOf(18)).toBeGreaterThan(order.lastIndexOf(19)); // session after laps
    });

    it('encodes a timed station without repetitions or weight', async () => {
        const block = makeBlock({
            id: 10,
            exercises: [
                {
                    id: 1,
                    name: 'Plank',
                    working_weight_kg: 0,
                    prescribed_reps: null,
                    achievement_floor: null,
                    progression_target: null,
                    position: 1,
                    primary_muscle_group_slug: 'core',
                },
            ],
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
                    completed_at: at(0),
                }),
            ],
        });

        const { messages } = decodeFit(await encodeWorkoutFit(makeWorkout([block])));
        const active = (messages.setMesgs ?? []).filter((set) => set.setType === 'active');

        expect(active).toHaveLength(1);
        expect(active[0]?.duration).toBe(60);
        expect(active[0]?.repetitions).toBeUndefined();
        expect(active[0]?.weight).toBeUndefined();
    });
});
