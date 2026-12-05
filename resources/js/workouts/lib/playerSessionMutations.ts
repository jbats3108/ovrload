import { clearParked } from '@/routes/workouts';
import { destroy as adHocBlocksDestroy } from '@/routes/workouts/ad-hoc-blocks';
import { store as adHocExercisesStore } from '@/routes/workouts/ad-hoc-exercises';
import { later as blocksLater, skipRest as blocksSkipRest, skipRound as blocksSkipRound } from '@/routes/workouts/blocks';
import {
    complete as setsComplete,
    demoteDropset as setsDemoteDropset,
    promoteDropset as setsPromoteDropset,
    remove as setsRemove,
} from '@/routes/workouts/sets';
import { add as workingSetsAdd } from '@/routes/workouts/working-sets';
import type { CompleteSetPayload } from '@/workouts/lib/playerSetLog';
import { router, type InertiaForm } from '@inertiajs/vue3';
import type { Ref } from 'vue';

type MutatingRef = Ref<boolean>;

export type SessionMutationOptions = {
    mutating?: MutatingRef;
    onSuccess?: () => void;
    onFinish?: () => void;
    onError?: () => void;
};

type CompleteSetForm = InertiaForm<{
    reps?: number | null;
    duration_seconds?: number | null;
    weight_kg?: number | null;
    note?: string | null;
    segments?: Array<{ weight_kg: number }>;
    is_skipped?: boolean;
}>;

const visitOptions = {
    preserveScroll: true,
    only: ['workout'],
};

function beginMutation(options: SessionMutationOptions): boolean {
    if (options.mutating?.value) {
        return false;
    }

    if (options.mutating) {
        options.mutating.value = true;
    }

    return true;
}

function finishMutation(options: SessionMutationOptions): void {
    if (options.mutating) {
        options.mutating.value = false;
    }

    options.onFinish?.();
}

/** Mirrors backend `WorkoutSessionService::completeSet` route visit. */
export function postCompleteSet(
    form: CompleteSetForm,
    workoutId: string,
    setId: number,
    payload: CompleteSetPayload,
    options: Pick<SessionMutationOptions, 'onSuccess' | 'onError'> = {},
): void {
    form.transform(() => payload).post(setsComplete.url({ workout: workoutId, set: setId }), {
        ...visitOptions,
        onSuccess: options.onSuccess,
        onError: options.onError,
    });
}

/** Mirrors backend `WorkoutSessionService::promoteToDropset`. */
export function promoteToDropset(
    workoutId: string,
    setId: number,
    segments: Array<{ weight_kg: number }>,
    options: SessionMutationOptions = {},
): void {
    if (!beginMutation(options)) {
        return;
    }

    router.post(
        setsPromoteDropset.url({ workout: workoutId, set: setId }),
        { segments },
        {
            ...visitOptions,
            onSuccess: options.onSuccess,
            onFinish: () => finishMutation(options),
        },
    );
}

/** Mirrors backend `WorkoutSessionService::demoteFromDropset`. */
export function demoteFromDropset(workoutId: string, setId: number, options: SessionMutationOptions = {}): void {
    if (!beginMutation(options)) {
        return;
    }

    router.post(
        setsDemoteDropset.url({ workout: workoutId, set: setId }),
        {},
        {
            ...visitOptions,
            onSuccess: options.onSuccess,
            onFinish: () => finishMutation(options),
        },
    );
}

/** Mirrors backend `WorkoutSessionService::addWorkingSet`. */
export function addWorkingSet(workoutId: string, blockId: number, options: SessionMutationOptions = {}): void {
    if (!beginMutation(options)) {
        return;
    }

    router.post(
        workingSetsAdd.url([workoutId, blockId]),
        {},
        {
            ...visitOptions,
            onSuccess: options.onSuccess,
            onFinish: () => finishMutation(options),
        },
    );
}

/** Mirrors backend `WorkoutSessionService::removeWorkingSetRound`. */
export function removeWorkingSet(workoutId: string, setId: number, options: SessionMutationOptions = {}): void {
    if (!beginMutation(options)) {
        return;
    }

    router.delete(setsRemove.url([workoutId, setId]), {
        ...visitOptions,
        onSuccess: options.onSuccess,
        onFinish: () => finishMutation(options),
    });
}

/** Mirrors backend `WorkoutSessionService::addAdHocExercise`. */
export function addAdHocExercise(workoutId: string, exerciseId: number, options: SessionMutationOptions = {}): void {
    if (!beginMutation(options)) {
        return;
    }

    router.post(
        adHocExercisesStore.url(workoutId),
        { exercise_id: exerciseId },
        {
            ...visitOptions,
            onSuccess: options.onSuccess,
            onFinish: () => finishMutation(options),
        },
    );
}

/** Mirrors backend `WorkoutSessionService::removeAdHocBlock`. */
export function removeAdHocBlock(workoutId: string, blockId: number, options: SessionMutationOptions = {}): void {
    if (!beginMutation(options)) {
        return;
    }

    router.delete(adHocBlocksDestroy.url([workoutId, blockId]), {
        ...visitOptions,
        onSuccess: options.onSuccess,
        onFinish: () => finishMutation(options),
    });
}

/** Mirrors backend `WorkoutSessionService::skipRestOfBlock`. */
export function skipRestOfBlock(workoutId: string, blockId: number, options: SessionMutationOptions = {}): void {
    if (!beginMutation(options)) {
        return;
    }

    router.post(
        blocksSkipRest.url([workoutId, blockId]),
        {},
        {
            ...visitOptions,
            onSuccess: options.onSuccess,
            onFinish: () => finishMutation(options),
        },
    );
}

/** Mirrors backend `WorkoutSessionService::skipRound`. */
export function skipRound(workoutId: string, blockId: number, roundIndex: number, options: SessionMutationOptions = {}): void {
    if (!beginMutation(options)) {
        return;
    }

    router.post(
        blocksSkipRound.url([workoutId, blockId]),
        { round_index: roundIndex },
        {
            ...visitOptions,
            onSuccess: options.onSuccess,
            onError: options.onError,
            onFinish: () => finishMutation(options),
        },
    );
}

/** Mirrors backend `WorkoutSessionService::parkBlockForLater`. */
export function parkBlockForLater(workoutId: string, blockId: number, options: SessionMutationOptions = {}): void {
    if (!beginMutation(options)) {
        return;
    }

    router.post(
        blocksLater.url([workoutId, blockId]),
        {},
        {
            ...visitOptions,
            onSuccess: options.onSuccess,
            onFinish: () => finishMutation(options),
        },
    );
}

/** Mirrors backend `WorkoutSessionService::clearParkedBlocks`. */
export function clearParkedBlocks(workoutId: string, options: SessionMutationOptions = {}): Promise<void> {
    return new Promise((resolve, reject) => {
        if (!beginMutation(options)) {
            reject(new Error('Mutation already in progress'));
            return;
        }

        let failed = false;

        router.post(
            clearParked.url(workoutId),
            {},
            {
                ...visitOptions,
                onSuccess: () => {
                    options.onSuccess?.();
                },
                onError: () => {
                    failed = true;
                    options.onError?.();
                },
                onFinish: () => {
                    finishMutation(options);
                    if (failed) {
                        reject(new Error('Failed to clear parked groups'));
                        return;
                    }
                    resolve();
                },
            },
        );
    });
}
