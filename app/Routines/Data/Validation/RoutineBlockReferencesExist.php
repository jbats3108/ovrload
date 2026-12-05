<?php

namespace App\Routines\Data\Validation;

use App\ExerciseProfiles\Models\ExerciseProfile;
use App\Exercises\Models\Exercise;
use Illuminate\Validation\Validator;

/**
 * Resolves every exercise and exercise-profile reference in a routine payload with one
 * query per table, instead of one `exists` query per block exercise.
 *
 * The nested `#[Exists]` attributes this replaces produced an N+1 on every routine save.
 * The same guarantee (an invalid reference is a validation error) and the same dotted
 * error keys are kept; only the query count changes.
 */
final class RoutineBlockReferencesExist
{
    public function check(Validator $validator): void
    {
        $blocks = $validator->getData()['blocks'] ?? null;

        if (! is_array($blocks)) {
            return;
        }

        /** @var array<int, list<string>> $exercisePaths */
        $exercisePaths = [];
        /** @var array<int, list<string>> $profilePaths */
        $profilePaths = [];

        foreach ($blocks as $blockIndex => $block) {
            if (! is_array($block)) {
                continue;
            }

            $exercises = $block['exercises'] ?? null;

            if (! is_array($exercises)) {
                continue;
            }

            foreach ($exercises as $exerciseIndex => $exercise) {
                if (! is_array($exercise)) {
                    continue;
                }

                $path = "blocks.{$blockIndex}.exercises.{$exerciseIndex}";

                $this->collectReference($exercisePaths, $exercise['exercise_id'] ?? null, "{$path}.exercise_id");
                $this->collectReference($exercisePaths, $exercise['deload_exercise_id'] ?? null, "{$path}.deload_exercise_id");
                $this->collectReference($profilePaths, $exercise['exercise_profile_id'] ?? null, "{$path}.exercise_profile_id");
            }
        }

        $this->addMissingErrors($validator, Exercise::class, $exercisePaths);
        $this->addMissingErrors($validator, ExerciseProfile::class, $profilePaths);
    }

    /**
     * @param  array<int, list<string>>  $paths
     */
    private function collectReference(array &$paths, mixed $id, string $path): void
    {
        if (is_int($id) || (is_string($id) && ctype_digit($id))) {
            $paths[(int) $id][] = $path;
        }
    }

    /**
     * @param  class-string<Exercise|ExerciseProfile>  $model
     * @param  array<int, list<string>>  $paths
     */
    private function addMissingErrors(Validator $validator, string $model, array $paths): void
    {
        if ($paths === []) {
            return;
        }

        /** @var list<int|string> $resolved */
        $resolved = $model::query()
            ->whereKey(array_keys($paths))
            ->pluck('id')
            ->all();

        $found = array_map(intval(...), $resolved);

        foreach (array_diff(array_keys($paths), $found) as $missingId) {
            foreach ($paths[$missingId] as $path) {
                $validator->errors()->add($path, trans('validation.exists', ['attribute' => $path]));
            }
        }
    }
}
