<?php

namespace App\Routines\Support;

use App\ExerciseProfiles\Models\ExerciseProfile;
use App\Exercises\Models\Exercise;
use App\Routines\Data\Editor\SyncRoutineBlockData;
use App\Routines\Data\Editor\SyncRoutineData;
use App\Users\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use InvalidArgumentException;

/**
 * Every exercise and exercise profile a routine payload references, resolved up front
 * with a single query per table.
 *
 * The block writers used to resolve one reference per block exercise (an `exists` for
 * the exercise and a `find` for its profile), which turned every routine save into an
 * N+1. They now assert against this preloaded set instead.
 */
final readonly class RoutineReferenceSet
{
    /**
     * @param  array<int, true>  $availableExerciseIds
     * @param  array<int, ExerciseProfile>  $profiles
     */
    private function __construct(
        private array $availableExerciseIds,
        private array $profiles,
    ) {}

    public static function forData(User $user, SyncRoutineData $data): self
    {
        /** @var list<int> $exerciseIds */
        $exerciseIds = [];
        /** @var list<int> $profileIds */
        $profileIds = [];

        if ($data->defaultExerciseProfileId !== null) {
            $profileIds[] = $data->defaultExerciseProfileId;
        }

        foreach ($data->blocks?->all() ?? [] as $block) {
            if ($block->sharedProfileId !== null) {
                $profileIds[] = $block->sharedProfileId;
            }

            foreach ($block->exercises->all() as $exercise) {
                $exerciseIds[] = $exercise->exerciseId;

                if ($exercise->deloadExerciseId !== null) {
                    $exerciseIds[] = $exercise->deloadExerciseId;
                }

                if ($exercise->exerciseProfileId !== null) {
                    $profileIds[] = $exercise->exerciseProfileId;
                }
            }
        }

        return new self(
            self::availableExerciseIds($user, $exerciseIds),
            self::profilesById($profileIds),
        );
    }

    public static function forBlock(User $user, SyncRoutineBlockData $block): self
    {
        /** @var list<int> $exerciseIds */
        $exerciseIds = [];
        /** @var list<int> $profileIds */
        $profileIds = [];

        if ($block->sharedProfileId !== null) {
            $profileIds[] = $block->sharedProfileId;
        }

        foreach ($block->exercises->all() as $exercise) {
            $exerciseIds[] = $exercise->exerciseId;

            if ($exercise->deloadExerciseId !== null) {
                $exerciseIds[] = $exercise->deloadExerciseId;
            }

            if ($exercise->exerciseProfileId !== null) {
                $profileIds[] = $exercise->exerciseProfileId;
            }
        }

        return new self(
            self::availableExerciseIds($user, $exerciseIds),
            self::profilesById($profileIds),
        );
    }

    /**
     * @throws InvalidArgumentException
     */
    public function assertExerciseAvailable(int $exerciseId): void
    {
        if (! isset($this->availableExerciseIds[$exerciseId])) {
            throw new InvalidArgumentException("Exercise {$exerciseId} is not available for this routine.");
        }
    }

    /**
     * @throws ModelNotFoundException
     */
    public function profileOrFail(int $profileId): ExerciseProfile
    {
        return $this->profiles[$profileId]
            ?? throw (new ModelNotFoundException)->setModel(ExerciseProfile::class, [$profileId]);
    }

    /**
     * @param  list<int>  $exerciseIds
     * @return array<int, true>
     */
    private static function availableExerciseIds(User $user, array $exerciseIds): array
    {
        if ($exerciseIds === []) {
            return [];
        }

        $available = Exercise::query()
            ->forUser($user)
            ->whereKey(array_values(array_unique($exerciseIds)))
            ->pluck('id')
            ->all();

        $set = [];

        foreach ($available as $id) {
            $set[(int) $id] = true;
        }

        return $set;
    }

    /**
     * @param  list<int>  $profileIds
     * @return array<int, ExerciseProfile>
     */
    private static function profilesById(array $profileIds): array
    {
        if ($profileIds === []) {
            return [];
        }

        $profiles = [];

        foreach (
            ExerciseProfile::query()
                ->whereKey(array_values(array_unique($profileIds)))
                ->get() as $profile
        ) {
            $profiles[(int) $profile->id] = $profile;
        }

        return $profiles;
    }
}
