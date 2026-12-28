import type { ExerciseOption } from '@/routines/types';
import { formatDate } from '@/shared/lib/formatDate';
import { formatKg } from '@/workouts/lib/historyDisplay';

/**
 * Picker hint for an exercise this lifter has already trained:
 * "Last 140kg × 5 · 12 Jan 2026 · Barbell Strength".
 *
 * Display only — the working weight field is never filled from it.
 */
export function exerciseProgressHint(exercise: ExerciseOption, weightUnit: string): string | null {
    const weightKg = exercise.last_weight_kg;

    if (weightKg == null || weightKg <= 0) {
        return null;
    }

    const parts = [`Last ${formatKg(weightKg)}${weightUnit} × ${exercise.last_reps ?? '—'}`];

    if (exercise.last_achieved_at) {
        parts.push(formatDate(exercise.last_achieved_at));
    }

    if (exercise.last_routine_name) {
        parts.push(exercise.last_routine_name);
    }

    if (exercise.via_exercise_name) {
        parts.push(`via ${exercise.via_exercise_name}`);
    }

    return parts.join(' · ');
}
