<?php

namespace App\Exercises\Http\Controllers;

use App\Exercises\Data\StoreExerciseAliasData;
use App\Exercises\Exceptions\ExerciseAliasException;
use App\Exercises\Services\ExerciseAliasService;
use App\Shared\Http\Controllers\Controller;
use App\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class StoreExerciseAliasController extends Controller
{
    public function __invoke(
        Request $request,
        StoreExerciseAliasData $data,
        ExerciseAliasService $aliases,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        try {
            $aliases->create($user, $data);
        } catch (ExerciseAliasException $exception) {
            throw ValidationException::withMessages(['source_exercise_id' => $exception->getMessage()]);
        }

        return redirect()
            ->route('training.edit')
            ->with('success', 'Exercise link saved.');
    }
}
