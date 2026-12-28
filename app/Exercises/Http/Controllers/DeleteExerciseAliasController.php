<?php

namespace App\Exercises\Http\Controllers;

use App\Exercises\Models\ExerciseAlias;
use App\Exercises\Services\ExerciseAliasService;
use App\Shared\Http\Controllers\Controller;
use App\Users\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DeleteExerciseAliasController extends Controller
{
    public function __invoke(
        Request $request,
        ExerciseAlias $exerciseAlias,
        ExerciseAliasService $aliases,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();
        Gate::authorize('delete', $exerciseAlias);

        $aliases->delete($user, $exerciseAlias);

        return redirect()
            ->route('training.edit')
            ->with('success', 'Exercise link removed.');
    }
}
