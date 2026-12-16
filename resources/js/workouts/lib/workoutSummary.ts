import { formatKg, historyBlockTitle } from '@/workouts/lib/historyDisplay';
import type { PlayerBlock, PlayerSet, WorkoutPayload } from '@/workouts/types';

/**
 * Builds the copy-to-clipboard workout summary: plain text, one block per
 * section, ready to paste into a Strava activity description.
 *
 * Weights stay in kg to match the rest of the app (and the `.fit` export).
 */

function loadText(set: PlayerSet): string {
    if (set.is_skipped) {
        return 'skipped';
    }

    const note = set.note === null || set.note === undefined || set.note === '' ? '' : ` — ${set.note}`;
    const segments = set.is_dropset ? set.segments.map((segment) => segment.weight_kg) : [];
    const candidates = segments.length >= 2 ? segments : [set.logged_weight_kg ?? set.target_weight_kg ?? null];
    // Zero means bodyweight / unloaded, which reads better as "reps" than "0kg".
    const weightText = candidates
        .filter((weight): weight is number => weight !== null && weight > 0)
        .map((weight) => `${formatKg(weight)}kg`)
        .join(' → ');

    if (set.prescription_mode === 'duration') {
        const seconds = set.logged_duration_seconds ?? set.target_duration_seconds ?? 0;

        return weightText === '' ? `${seconds}s${note}` : `${seconds}s @ ${weightText}${note}`;
    }

    const reps = set.logged_reps ?? set.target_reps ?? 0;

    return weightText === '' ? `${reps} reps${note}` : `${reps} × ${weightText}${note}`;
}

function restSuffix(sets: PlayerSet[]): string {
    const rest = sets[0]?.rest_seconds ?? 0;

    return rest > 0 ? ` (rest ${rest}s)` : '';
}

function groupSets(block: PlayerBlock, groupType: PlayerSet['group_type']): Array<{ exerciseName: string; sets: PlayerSet[] }> {
    const groups = new Map<number, PlayerSet[]>();

    block.sets
        .filter((set) => set.group_type === groupType)
        .forEach((set) => {
            const existing = groups.get(set.workout_block_exercise_id);

            if (existing === undefined) {
                groups.set(set.workout_block_exercise_id, [set]);

                return;
            }

            existing.push(set);
        });

    return [...groups.values()].map((sets) => ({
        exerciseName: [...sets].sort((a, b) => a.set_index - b.set_index)[0]?.exercise_name ?? 'Exercise',
        sets: [...sets].sort((a, b) => a.set_index - b.set_index),
    }));
}

function warmUpLine(groups: Array<{ exerciseName: string; sets: PlayerSet[] }>): string {
    if (groups.length === 1) {
        return `  Warm-up: ${(groups[0]?.sets ?? []).map((set) => loadText(set)).join(' · ')}`;
    }

    return groups.map((group) => `  ${group.exerciseName} warm-up: ${group.sets.map((set) => loadText(set)).join(' · ')}`).join('\n');
}

function formatHeading(workout: WorkoutPayload): string {
    const started = workout.started_at === null || workout.started_at === undefined ? null : Date.parse(workout.started_at);
    const finished = workout.finished_at === null || workout.finished_at === undefined ? null : Date.parse(workout.finished_at);
    const parts: string[] = [];

    if (finished !== null) {
        parts.push(new Date(finished).toLocaleDateString(undefined, { day: 'numeric', month: 'short', year: 'numeric' }));
    }

    if (started !== null && finished !== null && finished > started) {
        parts.push(`${Math.max(1, Math.round((finished - started) / 60000))} min`);
    }

    return parts.length === 0 ? workout.routine_name : `${workout.routine_name} — ${parts.join(' · ')}`;
}

/**
 * Plain-text summary of a finished workout. Returns an empty string when the
 * workout has no completed sets to describe.
 */
export function buildWorkoutSummary(workout: WorkoutPayload): string {
    const sections: string[] = [];
    let blockCount = 0;

    workout.blocks.forEach((block) => {
        const warmUpGroups = groupSets(block, 'warm_up').filter((group) => group.sets.some((set) => set.completed && !set.is_skipped));
        const groups = groupSets(block, 'working').filter((group) => group.sets.some((set) => set.completed));

        if (warmUpGroups.length === 0 && groups.length === 0) {
            return;
        }

        const lines: string[] = [];
        const title = historyBlockTitle(block);
        const showExerciseName = groups.length > 1 || block.type === 'circuit';

        lines.push(`${title}${block.type === 'circuit' ? ' (circuit)' : ''}`);

        if (warmUpGroups.length > 0) {
            lines.push(warmUpLine(warmUpGroups));
        }

        groups.forEach((group) => {
            const prefix = showExerciseName ? `${group.exerciseName}: ` : '';
            const loads = group.sets.map((set) => loadText(set)).join(' · ');

            lines.push(`  ${prefix}${loads}${restSuffix(group.sets)}`);
        });

        sections.push(lines.join('\n'));
        blockCount += 1;
    });

    if (blockCount === 0) {
        return '';
    }

    return [formatHeading(workout), '', ...sections.flatMap((section) => [section, ''])].join('\n').trimEnd();
}
