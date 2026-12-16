import { fitCategoryForExercise } from '@/workouts/lib/fitCategories';
import { buildFitTimeline, type FitTimelineStep } from '@/workouts/lib/fitTimeline';
import type { PlayerBlock, PlayerSet, WorkoutPayload } from '@/workouts/types';

/**
 * Encodes a finished workout as a binary FIT activity using the official
 * `@garmin/fitsdk` encoder (loaded lazily so the SDK never lands in the initial
 * bundle, and never during SSR).
 *
 * Message order follows the protocol: file_id → device_info → timer start event →
 * record stream → exercise_title/set detail → timer stop event → lap → session →
 * activity. The trailing `activity` summary is what Garmin (and most validators)
 * read for totals — a file without it is refused as having no activity.
 *
 * Values marked "profile" below are enum numbers copied from the SDK profile
 * (21.223.0); see `fitCategories.ts` for the exercise category tables.
 */

/** FIT dateTime is seconds since 1989-12-31T00:00:00Z; the SDK converts Dates. */
const FILE_TYPE_ACTIVITY = 4; // profile: file.activity
const MANUFACTURER_GARMIN = 1; // profile: manufacturer.garmin
/** Unspecified product id — we identify as OVRLOAD via productName, not as a real device. */
const PRODUCT_UNSPECIFIED = 0;
const DEVICE_INDEX_CREATOR = 0; // profile: deviceIndex.creator
const SOFTWARE_VERSION = 100; // scale 100 → 1.00
const SPORT_TRAINING = 10; // profile: sport.training
const SUB_SPORT_STRENGTH_TRAINING = 20; // profile: subSport.strengthTraining
const SET_TYPE_REST = 0; // profile: setType.rest
const SET_TYPE_ACTIVE = 1; // profile: setType.active
const WEIGHT_UNIT_KILOGRAM = 1; // profile: fitBaseUnit.kilogram
const EVENT_TIMER = 0; // profile: event.timer
const EVENT_ACTIVITY = 26; // profile: event.activity
const EVENT_TYPE_START = 0; // profile: eventType.start
const EVENT_TYPE_STOP = 1; // profile: eventType.stop
const EVENT_TYPE_STOP_ALL = 4; // profile: eventType.stopAll
const ACTIVITY_TYPE_MANUAL = 0; // profile: activity.manual
const SESSION_TRIGGER_ACTIVITY_END = 0; // profile: sessionTrigger.activityEnd

const PRODUCT_NAME = 'OVRLOAD';

/**
 * A FIT message is a plain object keyed by profile field name; the SDK resolves
 * fields by name and skips unknown ones. The SDK's own type does not allow extra
 * properties, so casts funnel through {@link createWriter}.
 */
type FitEncoderLike = {
    writeMesg: (mesg: unknown) => unknown;
    close: () => Uint8Array;
};

type ExerciseIndexEntry = {
    category: number;
    subtype?: number;
};

type FitMessage = Record<string, unknown> & { mesgNum: number };

/** FNV-1a over the workout ULID so every export of a workout shares a device id. */
export function serialNumberFor(workoutId: string): number {
    let hash = 0x811c9dc5;

    for (let index = 0; index < workoutId.length; index++) {
        hash ^= workoutId.charCodeAt(index);
        hash = Math.imul(hash, 0x01000193) >>> 0;
    }

    // uint32z: zero is reserved, so never return it.
    return (hash % 0xffffffff) + 1;
}

export function fitFileNameFor(workout: WorkoutPayload): string {
    const slug =
        workout.routine_name
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '')
            .slice(0, 60) || 'workout';
    const stampSource = workout.finished_at ?? workout.started_at;
    const stamp = stampSource === null || stampSource === undefined ? new Date() : new Date(stampSource);
    const pad = (value: number): string => String(value).padStart(2, '0');

    return `ovrload-${slug}-${stamp.getFullYear()}${pad(stamp.getMonth() + 1)}${pad(stamp.getDate())}-${pad(stamp.getHours())}${pad(stamp.getMinutes())}.fit`;
}

function buildExerciseIndex(blocks: PlayerBlock[]): Map<number, ExerciseIndexEntry> {
    const index = new Map<number, ExerciseIndexEntry>();

    blocks.forEach((block) => {
        block.exercises.forEach((exercise) => {
            const match = fitCategoryForExercise({
                name: exercise.name,
                primaryMuscleGroupSlug: exercise.primary_muscle_group_slug,
                equipment: exercise.equipment,
            });

            index.set(exercise.id, {
                category: match.category,
                subtype: match.subtype,
            });
        });
    });

    return index;
}

function durationSeconds(step: FitTimelineStep): number {
    return Math.max(1, Math.round((step.endMs - step.startMs) / 1000));
}

/** Logged load wins; the prescription is the fallback. Returns null for bodyweight. */
function weightKgFor(set: PlayerSet): number | null {
    if (set.is_dropset && set.segments.length >= 2) {
        const first = set.segments[0]?.weight_kg ?? null;

        return first === null || first <= 0 ? null : first;
    }

    const weight = set.logged_weight_kg ?? set.target_weight_kg ?? null;

    return weight === null || weight <= 0 ? null : weight;
}

function repetitionsFor(set: PlayerSet): number | null {
    if (set.prescription_mode === 'duration') {
        return null;
    }

    const reps = set.logged_reps ?? set.target_reps ?? null;

    return reps === null || reps <= 0 ? null : reps;
}

/**
 * Encode the whole workout as a FIT activity file.
 *
 * Always one session and one lap per block. Heart rate is synthesised by
 * {@link buildFitTimeline}; see the tutorial for what that means for the user.
 */
export async function encodeWorkoutFit(workout: WorkoutPayload): Promise<Uint8Array> {
    const { Encoder } = await import('@garmin/fitsdk');
    const encoder = new Encoder() as unknown as FitEncoderLike;
    const write = (message: FitMessage): void => {
        encoder.writeMesg(message);
    };

    const timeline = buildFitTimeline(workout);
    const exercises = buildExerciseIndex(workout.blocks);
    const serial = serialNumberFor(workout.id);

    write({
        mesgNum: 0,
        type: FILE_TYPE_ACTIVITY,
        manufacturer: MANUFACTURER_GARMIN,
        product: PRODUCT_UNSPECIFIED,
        serialNumber: serial,
        timeCreated: new Date(timeline.startMs),
        productName: PRODUCT_NAME,
    });

    write({
        mesgNum: 23,
        timestamp: new Date(timeline.endMs),
        deviceIndex: DEVICE_INDEX_CREATOR,
        manufacturer: MANUFACTURER_GARMIN,
        product: PRODUCT_UNSPECIFIED,
        serialNumber: serial,
        softwareVersion: SOFTWARE_VERSION,
        productName: PRODUCT_NAME,
    });

    // Timer framing so Garmin bounds the activity window from the file itself.
    write({
        mesgNum: 21,
        timestamp: new Date(timeline.startMs),
        event: EVENT_TIMER,
        eventType: EVENT_TYPE_START,
        eventGroup: 0,
    });

    timeline.records.forEach((record) => {
        write({ mesgNum: 20, timestamp: new Date(record.timestampMs), heartRate: record.heartRate });
    });

    let exerciseMessageIndex = 0;
    let setMessageIndex = 0;
    let lastExerciseId: number | null = null;

    timeline.steps.forEach((step) => {
        // Setup pauses have no FIT strength equivalent; the surrounding rest covers them.
        if (step.kind === 'setup') {
            return;
        }

        const set = step.set;

        // Filler idle time only exists to reach the real window end.
        if (set === undefined) {
            return;
        }

        const exercise = exercises.get(set.workout_block_exercise_id) ?? null;
        let wktStepIndex: number | null = null;

        if (step.kind === 'active' && exercise !== null) {
            if (lastExerciseId !== set.workout_block_exercise_id) {
                lastExerciseId = set.workout_block_exercise_id;
                wktStepIndex = exerciseMessageIndex++;

                write({
                    mesgNum: 264,
                    messageIndex: wktStepIndex,
                    exerciseCategory: exercise.category,
                    ...(exercise.subtype === undefined ? {} : { exerciseName: exercise.subtype }),
                });
            } else {
                // Reuse the title already written for this exercise.
                wktStepIndex = Math.max(0, exerciseMessageIndex - 1);
            }
        }

        const repetitions = step.kind === 'active' ? repetitionsFor(set) : null;
        const weightKg = step.kind === 'active' ? weightKgFor(set) : null;

        write({
            mesgNum: 225,
            timestamp: new Date(step.endMs),
            startTime: new Date(step.startMs),
            duration: durationSeconds(step),
            setType: step.kind === 'active' ? SET_TYPE_ACTIVE : SET_TYPE_REST,
            messageIndex: setMessageIndex++,
            ...(wktStepIndex === null ? {} : { wktStepIndex }),
            ...(repetitions === null ? {} : { repetitions }),
            ...(weightKg === null ? {} : { weight: weightKg, weightDisplayUnit: WEIGHT_UNIT_KILOGRAM }),
            ...(step.kind === 'active' && exercise !== null ? { category: [exercise.category] } : {}),
            ...(step.kind === 'active' && exercise?.subtype !== undefined ? { categorySubtype: [exercise.subtype] } : {}),
        });
    });

    write({
        mesgNum: 21,
        timestamp: new Date(timeline.endMs),
        event: EVENT_TIMER,
        eventType: EVENT_TYPE_STOP_ALL,
        eventGroup: 0,
    });

    timeline.laps.forEach((lap, index) => {
        const lapRecords = timeline.records.filter((record) => record.timestampMs >= lap.startMs && record.timestampMs <= lap.endMs);
        const lapHeartRates = lapRecords.map((record) => record.heartRate);
        const activeMs = timeline.steps
            .filter((step) => step.kind === 'active' && step.blockId === lap.blockId)
            .reduce((total, step) => total + (step.endMs - step.startMs), 0);

        write({
            mesgNum: 19,
            timestamp: new Date(lap.endMs),
            startTime: new Date(lap.startMs),
            event: EVENT_TIMER,
            eventType: EVENT_TYPE_STOP,
            totalElapsedTime: Math.max(1, Math.round((lap.endMs - lap.startMs) / 1000)),
            totalTimerTime: Math.max(1, Math.round(activeMs / 1000)),
            messageIndex: index,
            sport: SPORT_TRAINING,
            subSport: SUB_SPORT_STRENGTH_TRAINING,
            avgHeartRate:
                lapHeartRates.length === 0
                    ? timeline.avgHeartRate
                    : Math.round(lapHeartRates.reduce((total, value) => total + value, 0) / lapHeartRates.length),
            maxHeartRate: lapHeartRates.length === 0 ? timeline.maxHeartRate : Math.max(...lapHeartRates),
        });
    });

    write({
        mesgNum: 18,
        timestamp: new Date(timeline.endMs),
        startTime: new Date(timeline.startMs),
        event: EVENT_TIMER,
        eventType: EVENT_TYPE_STOP,
        sport: SPORT_TRAINING,
        subSport: SUB_SPORT_STRENGTH_TRAINING,
        totalElapsedTime: Math.max(1, timeline.elapsedSeconds),
        totalTimerTime: Math.max(1, timeline.activeSeconds),
        avgHeartRate: timeline.avgHeartRate,
        maxHeartRate: timeline.maxHeartRate,
        firstLapIndex: 0,
        numLaps: timeline.laps.length,
        trigger: SESSION_TRIGGER_ACTIVITY_END,
    });

    // The activity summary must be the last message in the file. Garmin Connect and
    // most FIT consumers require it for totals and to treat the file as an activity.
    write({
        mesgNum: 34,
        timestamp: new Date(timeline.endMs),
        totalTimerTime: Math.max(1, timeline.activeSeconds),
        numSessions: 1,
        type: ACTIVITY_TYPE_MANUAL,
        event: EVENT_ACTIVITY,
        eventType: EVENT_TYPE_STOP,
        eventGroup: 0,
    });

    return encoder.close();
}

/**
 * Trigger a browser download of the encoded file. The filename mirrors the
 * workout so exports are identifiable in a Downloads folder.
 */
export function downloadFitFile(bytes: Uint8Array, filename: string): void {
    const blob = new Blob([bytes as BlobPart], { type: 'application/octet-stream' });
    const url = URL.createObjectURL(blob);
    const anchor = document.createElement('a');

    anchor.href = url;
    anchor.download = filename;
    document.body.appendChild(anchor);
    anchor.click();
    anchor.remove();
    URL.revokeObjectURL(url);
}
