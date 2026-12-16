import type { PlayerBlock, PlayerSet, WorkoutPayload } from '@/workouts/types';

/**
 * Reconstructs a continuous, timestamped timeline for a finished workout and
 * derives the synthetic heart-rate series used in the exported `.fit` file.
 *
 * Nothing in OVRLOAD stores per-set start times or heart rate, so:
 *   - set durations are estimated from reps (or the logged duration for timed sets),
 *   - rests come from the same-group rest, bounded by the real gap to the next logged set,
 *   - heart rate is synthesised (elevated through sets, decaying through rests).
 *
 * Everything here is pure so the FIT encoder stays a thin mapping layer.
 */

/** Records are sampled at this cadence across the whole workout window. */
export const RECORD_SAMPLE_SECONDS = 5;

const SECONDS_PER_REP = 3;
const WARM_UP_ACTIVE_SECONDS = 30;
const MIN_ACTIVE_SECONDS = 20;
const MAX_ACTIVE_SECONDS = 120;
const SETUP_SECONDS = 60;
/** Long unlogged gaps must not stretch a single rest message forever. */
const MAX_REST_SECONDS = 600;

const RESTING_HR = 108;
const IDLE_HR = 95;
const MIN_HR = 85;
const MAX_HR = 190;

/** Rough effort add-on per equipment type, in bpm over the active baseline. */
const EQUIPMENT_BONUS: Record<string, number> = {
    barbell: 15,
    ez_curl_bar: 12,
    machine: 10,
    cable: 10,
    dumbbell: 8,
    kettlebells: 8,
    medicine_ball: 7,
    bands: 5,
    body_only: 2,
    foam_roll: 0,
    exercise_ball: 3,
    other: 5,
};

export type FitTimelineStep = {
    kind: 'active' | 'rest' | 'setup';
    /** Present for active/rest steps. */
    set?: PlayerSet;
    blockId: number;
    startMs: number;
    endMs: number;
};

export type FitHeartRateSample = {
    timestampMs: number;
    heartRate: number;
};

export type FitLap = {
    blockId: number;
    block: PlayerBlock;
    startMs: number;
    endMs: number;
};

export type FitTimeline = {
    startMs: number;
    endMs: number;
    steps: FitTimelineStep[];
    records: FitHeartRateSample[];
    laps: FitLap[];
    /** Seconds actually spent lifting (FIT `totalTimerTime`). */
    activeSeconds: number;
    /** Whole elapsed window (FIT `totalElapsedTime`). */
    elapsedSeconds: number;
    avgHeartRate: number;
    maxHeartRate: number;
    /** True when the window was reconstructed because the workout has no real span. */
    isReconstructedWindow: boolean;
};

type OrderedSet = {
    block: PlayerBlock;
    blockIndex: number;
    set: PlayerSet;
};

function clamp(value: number, min: number, max: number): number {
    return Math.min(max, Math.max(min, value));
}

function parseTimestamp(value: string | null | undefined): number | null {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    const parsed = Date.parse(value);

    return Number.isFinite(parsed) ? parsed : null;
}

function segmentsFor(set: PlayerSet): number {
    return set.is_dropset ? Math.max(2, set.segments.length) : 1;
}

/** Seconds spent performing a set. Timed prescriptions use the logged/target duration. */
export function activeSecondsFor(set: PlayerSet): number {
    if (set.prescription_mode === 'duration') {
        const seconds = set.logged_duration_seconds ?? set.target_duration_seconds ?? 30;

        return clamp(seconds, 5, 3600);
    }

    if (set.group_type === 'warm_up') {
        return WARM_UP_ACTIVE_SECONDS;
    }

    const reps = set.logged_reps ?? set.target_reps ?? 0;
    const segments = segmentsFor(set);

    return clamp(reps * SECONDS_PER_REP * segments, MIN_ACTIVE_SECONDS, MAX_ACTIVE_SECONDS * segments);
}

/**
 * Rest after a set. Uses the real gap to the next logged set when we have one
 * (so the export tracks how the session actually ran), clamped to the prescribed
 * rest … unless the lifter simply moved on, in which case the gap wins.
 */
export function restSecondsFor(set: PlayerSet, nextStartMs: number | null, activeEndMs: number): number {
    const prescribed = clamp(set.rest_seconds ?? 0, 0, MAX_REST_SECONDS);

    if (nextStartMs === null) {
        return prescribed;
    }

    const gap = Math.round((nextStartMs - activeEndMs) / 1000);

    if (gap <= 0) {
        return prescribed;
    }

    return clamp(prescribed === 0 ? gap : prescribed, 0, Math.min(gap, MAX_REST_SECONDS));
}

/** Deterministic small wobble so the HR curve is not a flat line. */
function jitter(seed: number, index: number): number {
    const value = Math.sin(seed * 12.9898 + index * 78.233) * 43758.5453;

    return (value - Math.floor(value)) * 4 - 2;
}

function collectOrderedSets(workout: WorkoutPayload): OrderedSet[] {
    const rows: OrderedSet[] = [];

    workout.blocks.forEach((block, blockIndex) => {
        block.sets
            .filter((set) => set.completed && !set.is_skipped)
            .forEach((set) => {
                rows.push({ block, blockIndex, set });
            });
    });

    const stamps = rows.map((row) => parseTimestamp(row.set.completed_at));

    if (stamps.every((stamp) => stamp !== null)) {
        const byStamp = [...rows].sort((a, b) => (parseTimestamp(a.set.completed_at) as number) - (parseTimestamp(b.set.completed_at) as number));

        // Timestamps are authoritative when every set has one; payload order is the
        // tie-break so warm-ups still lead their block.
        return byStamp;
    }

    // Historical workouts write every set at the same instant, so fall back to
    // snapshot order (warm-ups first, then set index, then exercise position).
    return rows.sort((a, b) => {
        if (a.blockIndex !== b.blockIndex) {
            return a.blockIndex - b.blockIndex;
        }
        if (a.set.group_type !== b.set.group_type) {
            return a.set.group_type === 'warm_up' ? -1 : 1;
        }
        if (a.set.set_index !== b.set.set_index) {
            return a.set.set_index - b.set.set_index;
        }

        return a.set.workout_block_exercise_id - b.set.workout_block_exercise_id;
    });
}

/**
 * Extra idle time appended to fill the real window is capped so a forgotten
 * in-progress session cannot export a six-hour workout.
 */
const MAX_TRAILING_IDLE_MS = 90 * 60 * 1000;

function buildSteps(ordered: OrderedSet[], startMs: number): FitTimelineStep[] {
    const steps: FitTimelineStep[] = [];
    let cursor = startMs;

    ordered.forEach((row, index) => {
        const next = ordered[index + 1] ?? null;

        if (next !== null && next.block.id !== row.block.id && row.block.has_setup_after) {
            steps.push({ kind: 'setup', blockId: row.block.id, startMs: cursor, endMs: cursor + SETUP_SECONDS * 1000 });
            cursor += SETUP_SECONDS * 1000;
        }

        const activeMs = Math.round(activeSecondsFor(row.set) * 1000);
        const activeStart = cursor;

        steps.push({ kind: 'active', set: row.set, blockId: row.block.id, startMs: activeStart, endMs: activeStart + activeMs });
        cursor = activeStart + activeMs;

        if (next === null) {
            return;
        }

        const restSeconds = restSecondsFor(row.set, parseTimestamp(next.set.completed_at), cursor);

        if (restSeconds > 0) {
            steps.push({ kind: 'rest', set: row.set, blockId: row.block.id, startMs: cursor, endMs: cursor + restSeconds * 1000 });
            cursor += restSeconds * 1000;
        }
    });

    return steps;
}

function intensityTargetFor(step: FitTimelineStep): number {
    const set = step.set;

    if (set === undefined) {
        return RESTING_HR;
    }

    const bonus = EQUIPMENT_BONUS[set.equipment ?? 'other'] ?? 5;
    const dropsetBonus = set.is_dropset ? 8 : 0;
    const isWarmUp = set.group_type === 'warm_up';
    const baseline = isWarmUp ? 100 : 122;

    return clamp(baseline + bonus + dropsetBonus, 100, 178);
}

function synthesizeHeartRate(steps: FitTimelineStep[], startMs: number, endMs: number): FitHeartRateSample[] {
    const samples: FitHeartRateSample[] = [];
    let heartRate = RESTING_HR;
    let stepIndex = 0;
    let index = 0;

    for (let timestampMs = startMs; timestampMs <= endMs; timestampMs += RECORD_SAMPLE_SECONDS * 1000) {
        while (stepIndex < steps.length && (steps[stepIndex] as FitTimelineStep).endMs <= timestampMs) {
            stepIndex += 1;
        }

        const step = steps[stepIndex];
        const inIdleTail = step === undefined;
        const target = inIdleTail ? IDLE_HR : intensityTargetFor(step);
        const approach = inIdleTail ? 0.15 : step.kind === 'active' ? 0.4 : 0.25;
        const seed = step?.set?.workout_block_exercise_id ?? 1;

        heartRate += (target - heartRate) * approach;
        samples.push({
            timestampMs,
            heartRate: Math.round(clamp(heartRate + jitter(seed, index), MIN_HR, MAX_HR)),
        });

        index += 1;
    }

    return samples;
}

/** One lap per block, spanning its first to last step (tail idle lands in the last lap). */
function buildLaps(steps: FitTimelineStep[], blocks: PlayerBlock[], windowEndMs: number): FitLap[] {
    const blocksById = new Map(blocks.map((block) => [block.id, block]));
    const order: number[] = [];
    const spans = new Map<number, { startMs: number; endMs: number }>();

    steps.forEach((step) => {
        const existing = spans.get(step.blockId);

        if (existing === undefined) {
            order.push(step.blockId);
            spans.set(step.blockId, { startMs: step.startMs, endMs: step.endMs });

            return;
        }

        existing.endMs = step.endMs;
    });

    const laps: FitLap[] = [];

    order.forEach((blockId) => {
        const block = blocksById.get(blockId);
        const span = spans.get(blockId);

        if (block === undefined || span === undefined) {
            return;
        }

        laps.push({ blockId, block, startMs: span.startMs, endMs: span.endMs });
    });

    if (laps.length > 0) {
        (laps[laps.length - 1] as FitLap).endMs = windowEndMs;
    }

    return laps;
}

/**
 * Build the full timeline for a finished workout.
 *
 * The window is the real `started_at` → `finished_at` span when that is usable.
 * Historical workouts store both at the same instant, so a window is synthesised
 * from the computed step durations instead.
 */
export function buildFitTimeline(workout: WorkoutPayload): FitTimeline {
    const ordered = collectOrderedSets(workout);
    const startedAtMs = parseTimestamp(workout.started_at);
    const finishedAtMs = parseTimestamp(workout.finished_at);
    const anchorMs = startedAtMs ?? finishedAtMs ?? Date.now();
    const steps = buildSteps(ordered, anchorMs);
    const lastStep = steps.length > 0 ? (steps[steps.length - 1] as FitTimelineStep) : null;
    const computedEndMs = lastStep === null ? anchorMs : lastStep.endMs;

    const hasRealWindow = startedAtMs !== null && finishedAtMs !== null && finishedAtMs > startedAtMs;
    let endMs = computedEndMs;

    if (hasRealWindow && finishedAtMs !== null) {
        const trailingMs = Math.min(Math.max(finishedAtMs - computedEndMs, 0), MAX_TRAILING_IDLE_MS);

        if (trailingMs > 0) {
            // Fill the tail of the real window with idle time so the FIT session ends
            // when the lifter actually finished.
            steps.push({
                kind: 'rest',
                blockId: lastStep?.blockId ?? 0,
                startMs: computedEndMs,
                endMs: computedEndMs + trailingMs,
            });
        }

        endMs = computedEndMs + trailingMs;
    }

    const records = synthesizeHeartRate(steps, anchorMs, endMs);
    const activeSeconds = Math.round(
        steps.filter((step) => step.kind === 'active').reduce((total, step) => total + (step.endMs - step.startMs), 0) / 1000,
    );
    const heartRates = records.map((record) => record.heartRate);

    return {
        startMs: anchorMs,
        endMs,
        steps,
        records,
        laps: buildLaps(steps, workout.blocks, endMs),
        activeSeconds,
        elapsedSeconds: Math.round((endMs - anchorMs) / 1000),
        avgHeartRate: heartRates.length === 0 ? RESTING_HR : Math.round(heartRates.reduce((total, value) => total + value, 0) / heartRates.length),
        maxHeartRate: heartRates.length === 0 ? RESTING_HR : Math.max(...heartRates),
        isReconstructedWindow: !hasRealWindow,
    };
}
