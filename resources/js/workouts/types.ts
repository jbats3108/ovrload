import type { PlateStack } from '@/lib/plateCalculator';

export type { PlateProfile } from '@/settings/types';

export type PlayerSetSegment = {
    position: number;
    weight_kg: number;
};

export type PlayerSet = {
    id: number;
    workout_block_exercise_id: number;
    exercise_name: string;
    equipment: string | null;
    set_index: number;
    group_type: 'warm_up' | 'working';
    target_weight_kg: number | null;
    target_reps: number | null;
    logged_weight_kg: number | null;
    note?: string | null;
    plate_stack: PlateStack | null;
    logged_reps: number | null;
    completed: boolean;
    rest_seconds: number;
    has_setup_after: boolean;
    is_dropset: boolean;
    segments: PlayerSetSegment[];
    prescription_mode?: 'reps' | 'duration';
    target_duration_seconds?: number | null;
    logged_duration_seconds?: number | null;
    is_skipped?: boolean;
    /** ISO 8601 log time, or null while the set is still incomplete. */
    completed_at?: string | null;
};

export type PlayerBlockExercise = {
    id: number;
    name: string;
    equipment?: string | null;
    working_weight_kg: number;
    note?: string | null;
    prescribed_reps: number | null;
    achievement_floor: number | null;
    progression_target: number | null;
    position: number;
    prescription_mode?: 'reps' | 'duration';
    prescribed_duration_seconds?: number | null;
    primary_muscle_group_slug?: string | null;
    secondary_muscle_group_slug?: string | null;
};

export type PlayerBlock = {
    id: number;
    position: number;
    is_superset: boolean;
    is_ad_hoc: boolean;
    is_parked: boolean;
    has_setup_after: boolean;
    has_setup_after_warm_up: boolean;
    exercises: PlayerBlockExercise[];
    sets: PlayerSet[];
    type?: 'single' | 'superset' | 'circuit';
    stage_rest_seconds?: number | null;
};

export type WorkoutPayload = {
    id: string;
    routine_name: string;
    mode: string;
    progression_style: 'straight_sets' | 'progressive_overload';
    progressive_mid_block: 'ask' | 'auto';
    status: string;
    weight_unit: string;
    blocks: PlayerBlock[];
    /** ISO 8601, null on an in-progress workout that has not started/finished. */
    started_at?: string | null;
    finished_at?: string | null;
};

export type SetupPhase = 'after_warm_up' | 'after_block' | 'after_warm_up_step' | 'before_circuit';

export type Focus =
    | { kind: 'set'; blockIndex: number; setId: number }
    | { kind: 'setup'; blockIndex: number; phase: SetupPhase; warmUpStepIndex?: number }
    | { kind: 'done' };

export type Bump = {
    routine_block_exercise_id: number;
    exercise_name: string;
    from_weight_g: number;
    to_weight_g: number;
};

export type UndoBump = {
    bump_record_id: number;
    routine_block_exercise_id: number;
    exercise_name: string;
    from_weight_g: number;
    to_weight_g: number;
};

export type HistoryWorkout = {
    id: string;
    routine_name: string;
    routine_id: number;
    mode: string;
    finished_at: string;
};

export type HistoricalCreateSegment = {
    weight_kg: number;
};

export type HistoricalCreateSet = {
    exercise_position: number;
    exercise_name: string;
    set_index: number;
    is_dropset: boolean;
    weight_kg: number | null;
    reps: number | null;
    note?: string | null;
    segments: HistoricalCreateSegment[];
    prescription_mode?: 'reps' | 'duration';
    duration_seconds?: number | null;
    is_skipped?: boolean;
};

export type HistoricalCreateWarmUp = {
    exercise_position: number;
    exercise_name: string;
    set_index: number;
    weight_mode: 'percent' | 'bar' | 'fixed';
    percent_of_working: number | null;
    weight_kg: number | null;
    reps: number;
};

export type HistoricalCreateExercise = {
    position: number;
    name: string;
    equipment: string | null;
    working_weight_kg: number;
    prescribed_reps: number | null;
    deload_name: string | null;
    deload_equipment: string | null;
    deload_working_weight_kg: number | null;
    note?: string | null;
    deload_note?: string | null;
    prescription_mode?: 'reps' | 'duration';
    prescribed_duration_seconds?: number | null;
    deload_weight_factor: number;
    deload_reps_factor: number;
};

export type HistoricalCreateBlock = {
    position: number;
    is_superset: boolean;
    type?: 'single' | 'superset' | 'circuit';
    exercises: HistoricalCreateExercise[];
    working_set_count: number;
    working_sets: HistoricalCreateSet[];
    warm_ups: HistoricalCreateWarmUp[];
};

export type HistoricalCreateForm = {
    routine_slug: string;
    routine_name: string;
    blocks: HistoricalCreateBlock[];
};

export type InProgressWorkout = {
    id: string;
    routine_name: string;
    mode: string;
    parked_incomplete_count: number;
};
