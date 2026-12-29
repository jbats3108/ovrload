import type { WarmUpStep } from '@/settings/types';

export type { ExerciseProfileOption, WarmUpStep } from '@/settings/types';

export type ExerciseOption = {
    id: number;
    name: string;
    primary_muscle_group: string;
    is_custom?: boolean;
    equipment?: string | null;
    /** Heaviest set from this lifter's most recent finished workout, when one exists. */
    last_weight_kg?: number | null;
    last_reps?: number | null;
    last_achieved_at?: string | null;
    last_routine_name?: string | null;
    /** Set when the history came from an exercise linked to this one. */
    via_exercise_name?: string | null;
};

export type MuscleGroupOption = {
    name: string;
    slug: string;
};

export type EquipmentOption = {
    value: string;
    label: string;
};

export type BlockExercise = {
    exercise_id: number | null;
    exercise_profile_id?: number | null;
    exercise_profile_fingerprint?: string | null;
    working_weight_kg: number;
    prescribed_reps: number | null;
    prescription_mode?: 'reps' | 'duration';
    prescribed_duration_seconds?: number | null;
    note?: string | null;
    achievement_floor: number | null;
    floor_is_derived?: boolean | null;
    progression_target: number | null;
    deload_weight_factor?: number;
    deload_reps_factor?: number;
    deload_exercise_id: number | null;
    deload_working_weight_kg: number | null;
    deload_note?: string | null;
};

export type DropsetSegment = {
    weight_kg: number;
};

export type DropsetRecipe = {
    set_index: number;
    segments: DropsetSegment[];
};

export type Block = {
    type?: 'single' | 'superset' | 'circuit';
    stage_rest_seconds?: number | null;
    is_superset: boolean;
    has_setup_after: boolean;
    has_setup_after_warm_up: boolean;
    shared_profile_id?: number | null;
    shared_profile_fingerprint?: string | null;
    exercises: BlockExercise[];
    working: { set_count: number | null; rest_seconds: number; dropsets: DropsetRecipe[] };
    warm_up: { set_count: number; rest_seconds: number; steps: WarmUpStep[] };
};

export type RoutinePayload = {
    id: number;
    slug: string;
    name: string;
    default_exercise_profile_id?: number | null;
    deload_every_n: number;
    progression_style: 'straight_sets' | 'progressive_overload';
    progressive_mid_block: 'ask' | 'auto';
    updated_at: string;
    blocks: Block[];
};

/** Dashboard / list row for a routine the user owns. */
export type Routine = {
    id: number;
    slug: string;
    name: string;
    deload_every_n?: number;
    can_start?: boolean;
    /** Finished standard workouts since this routine's last finished deload (all standards if never deloaded). */
    standards_since_deload?: number;
    /** False until this routine has at least one finished deload workout. */
    has_finished_deload?: boolean;
};

export type EditorDensity = 'desktop' | 'mobile';

export type DropsetEditorDensity = {
    card: string;
    setLabel: string;
    select: string;
    segmentRow: string;
    weightInput: string;
    addDropContainer: string;
    addDropButton: string;
    rackControls: string;
    rackLabel: string;
    rackInput: string;
    rackFillButton: string;
    rackFillLabel: string;
};

export type DeloadSettingsDensity = {
    fieldsGrid: string;
    fieldLabel: string;
    fieldTitle: string;
    fieldHint: string;
    input: string;
    weightHint: string;
    repsHint: string;
    everyHint: string;
};

/** Read-only summary of a routine (`routines/Show`). */
export type RoutineSummaryWarmUpStep = {
    mode: 'percent' | 'bar' | 'fixed';
    reps: number;
    percent: number | null;
    /** Absolute load resolved by the server, in kg. Null when it cannot be computed. */
    load_kg: number | null;
    has_setup_after: boolean;
};

export type RoutineSummaryWarmUp = {
    set_count: number;
    rest_seconds: number;
    steps: RoutineSummaryWarmUpStep[];
};

export type RoutineSummaryDropset = {
    set_index: number;
    segments: { weight_kg: number }[];
};

export type RoutineSummarySetGroup = {
    set_count: number;
    rest_seconds: number;
    dropsets: RoutineSummaryDropset[];
};

export type RoutineSummaryExercise = {
    position: number;
    exercise_id: number | null;
    name: string;
    is_timed: boolean;
    working_weight_kg: number;
    prescribed_reps: number | null;
    prescribed_duration_seconds: number | null;
    note: string | null;
    deload_weight_factor: number;
    deload_reps_factor: number;
    deload_alternate_name: string | null;
    deload_alternate_weight_kg: number | null;
    deload_alternate_note: string | null;
};

export type RoutineSummaryBlock = {
    position: number;
    type: 'single' | 'superset' | 'circuit';
    has_setup_after: boolean;
    has_setup_after_warm_up: boolean;
    stage_rest_seconds: number | null;
    exercises: RoutineSummaryExercise[];
    working: RoutineSummarySetGroup;
    warm_up: RoutineSummaryWarmUp | null;
};

export type RoutineSummary = {
    id: number;
    slug: string;
    name: string;
    weight_unit: string;
    progression_style: 'straight_sets' | 'progressive_overload';
    progressive_mid_block: 'ask' | 'auto';
    deload_every_n: number;
    default_exercise_profile_name: string | null;
    updated_at: string;
    blocks: RoutineSummaryBlock[];
};
