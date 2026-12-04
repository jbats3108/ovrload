<?php

namespace App\Routines\Http\Controllers;

use App\Routines\Data\Summary\RoutineSummaryPageData;
use App\Routines\Models\Routine;
use App\Shared\Http\Controllers\Controller;
use App\Users\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShowRoutineController extends Controller
{
    public function __invoke(Request $request, Routine $routine): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('routines/Show', [
            'routine' => RoutineSummaryPageData::fromRoutine($routine, $user),
        ]);
    }
}
