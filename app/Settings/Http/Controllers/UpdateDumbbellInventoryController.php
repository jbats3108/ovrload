<?php

namespace App\Settings\Http\Controllers;

use App\Shared\Http\Controllers\Controller;
use App\Users\Data\UpdateDumbbellInventoryData;
use App\Users\Models\User;
use App\Users\Services\DumbbellInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UpdateDumbbellInventoryController extends Controller
{
    public function __invoke(
        UpdateDumbbellInventoryData $data,
        Request $request,
        DumbbellInventoryService $inventories,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        if ($data->hasDuplicateWeights()) {
            return back()->withErrors(['weights' => 'Dumbbell weights must be unique.']);
        }

        $inventories->upsert($user, $data);

        return redirect()
            ->route('training.edit')
            ->with('success', 'Dumbbell rack saved.');
    }
}
