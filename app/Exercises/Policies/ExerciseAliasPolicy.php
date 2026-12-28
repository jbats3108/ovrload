<?php

namespace App\Exercises\Policies;

use App\Exercises\Models\ExerciseAlias;
use App\Users\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ExerciseAliasPolicy
{
    use HandlesAuthorization;

    public function delete(User $user, ExerciseAlias $exerciseAlias): bool
    {
        return $exerciseAlias->user_id === $user->id;
    }
}
