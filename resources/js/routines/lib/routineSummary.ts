import type { RoutineSummaryBlock, RoutineSummaryDropset, RoutineSummaryExercise, RoutineSummaryWarmUpStep } from '@/routines/types';

/** Trim a kg value for display (supports 2dp loads like 28.75). */
export function formatKg(kg: number | null | undefined): string {
    if (kg == null) {
        return '—';
    }

    return String(parseFloat(kg.toFixed(2)));
}

/** Prescription text for an exercise: rep target or duration. */
export function formatPrescription(exercise: RoutineSummaryExercise): string {
    if (exercise.is_timed) {
        return `${exercise.prescribed_duration_seconds ?? 0}s`;
    }

    return `${exercise.prescribed_reps ?? 0} reps`;
}

/** Warm-up step without its load: `bar×10`, `50%×5`, `60kg×5`. */
export function warmUpStepLabel(step: RoutineSummaryWarmUpStep): string {
    if (step.mode === 'bar') {
        return `bar×${step.reps}`;
    }

    if (step.mode === 'fixed') {
        return `${formatKg(step.load_kg)}kg×${step.reps}`;
    }

    return `${step.percent ?? 0}%×${step.reps}`;
}

/** Absolute load for a warm-up step, or null when it cannot be resolved. */
export function warmUpStepLoad(step: RoutineSummaryWarmUpStep): string | null {
    return step.load_kg == null ? null : `${formatKg(step.load_kg)}kg`;
}

/** Heading for a block: exercise name(s). Fallback ordinal uses the UI noun “Exercise”. */
export function blockTitle(block: RoutineSummaryBlock): string {
    const names = [...block.exercises].sort((a, b) => a.position - b.position).map((exercise) => exercise.name);

    if (names.length === 0) {
        return `Exercise ${block.position}`;
    }

    if (block.type === 'circuit') {
        return names.join(' · ');
    }

    if (block.type === 'superset' && names.length >= 2) {
        return `${names[0]} / ${names[1]}`;
    }

    return names[0] ?? `Exercise ${block.position}`;
}

/** Dropset weight ladder: `80 → 60`. */
export function dropsetLabel(dropset: RoutineSummaryDropset): string {
    return dropset.segments.map((segment) => formatKg(segment.weight_kg)).join(' → ');
}

const DEFAULT_DELOAD_FACTOR = 0.5;

/** True when this exercise deloads differently from the default factors or has an alternate lift. */
export function hasDeload(exercise: RoutineSummaryExercise): boolean {
    return (
        exercise.deload_alternate_name != null ||
        exercise.deload_weight_factor !== DEFAULT_DELOAD_FACTOR ||
        exercise.deload_reps_factor !== DEFAULT_DELOAD_FACTOR
    );
}

/** One-line deload description: factors plus optional alternate lift. */
export function deloadLabel(exercise: RoutineSummaryExercise): string {
    const parts = [`${formatKg(exercise.deload_weight_factor)}× weight`, `${formatKg(exercise.deload_reps_factor)}× reps`];

    if (exercise.deload_alternate_name != null) {
        const weight = exercise.deload_alternate_weight_kg == null ? '' : ` @ ${formatKg(exercise.deload_alternate_weight_kg)}kg`;
        parts.push(`${exercise.deload_alternate_name}${weight}`.trim());
    }

    return parts.join(' · ');
}
