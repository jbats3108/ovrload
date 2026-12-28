<?php

namespace App\Settings\Http\Controllers;

use App\ExerciseProfiles\Services\ExerciseProfileService;
use App\Exercises\Enums\ExerciseEquipment;
use App\Exercises\Services\ExerciseAliasService;
use App\Exercises\Support\ExercisePickerOptions;
use App\MuscleGroups\Models\MuscleGroup;
use App\Shared\Enums\WarmUpWeightMode;
use App\Shared\Http\Controllers\Controller;
use App\Shared\Support\WarmUpStepSupport;
use App\Users\Data\UpdateTrainingDefaultsData;
use App\Users\Enums\ProgressionStyle;
use App\Users\Enums\ProgressiveMidBlock;
use App\Users\Enums\WarmUpDefaultsScope;
use App\Users\Models\User;
use App\Users\Services\DumbbellInventoryService;
use App\Users\Services\PlateProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\LaravelData\DataCollection;

class TrainingDefaultsController extends Controller
{
    public function edit(
        Request $request,
        PlateProfileService $profiles,
        ExerciseProfileService $exerciseProfiles,
        DumbbellInventoryService $dumbbellInventories,
        ExerciseAliasService $aliases,
        ExercisePickerOptions $pickerOptions,
    ): Response {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('settings/Training', [
            'warm_up_steps_default' => $user->resolvedWarmUpStepsDefault(),
            'warm_up_defaults_scope' => ($user->warm_up_defaults_scope ?? WarmUpDefaultsScope::AllBlocks)->value,
            'using_app_fallback' => $user->warm_up_steps_default === null,
            'achievement_floor_default' => $user->achievement_floor_default,
            'progression_target_default' => $user->resolvedDefaultTargetReps(),
            'progression_style_default' => ($user->progression_style_default ?? ProgressionStyle::StraightSets)->value,
            'progressive_mid_block_default' => ($user->progressive_mid_block_default ?? ProgressiveMidBlock::Ask)->value,
            'deload_every_n_default' => (int) $user->deload_every_n_default,
            'plate_profile' => $profiles->profilePayloadFor($user),
            'dumbbell_inventory' => $dumbbellInventories->payloadFor($user),
            'exercise_profiles' => $exerciseProfiles->pageDataFor($user)->toArray(),
            'exercise_links' => $aliases->payloadFor($user),
            'exercise_options' => $pickerOptions->deferFor($user),
            'muscle_groups' => MuscleGroup::query()
                ->orderBy('name')
                ->get()
                ->map(fn (MuscleGroup $group): array => [
                    'name' => $group->getName(),
                    'slug' => $group->getSlug(),
                ])
                ->values()
                ->all(),
            'equipment_options' => array_map(
                fn (ExerciseEquipment $equipment): array => [
                    'value' => $equipment->value,
                    'label' => $equipment->label(),
                ],
                ExerciseEquipment::cases(),
            ),
        ]);
    }

    public function update(UpdateTrainingDefaultsData $data, Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $steps = ! $data->warmUpStepsDefault instanceof DataCollection
            ? []
            : array_values(array_map(
                static fn ($step): array => WarmUpStepSupport::toStorage(
                    WarmUpStepSupport::normalize([
                        'mode' => $step->mode->value,
                        'percent' => $step->percent,
                        'weight_kg' => $step->weightKg,
                        'reps' => $step->reps,
                    ]) ?? [
                        'mode' => WarmUpWeightMode::Percent,
                        'percent' => 50,
                        'weight_g' => null,
                        'reps' => 5,
                    ],
                ),
                $data->warmUpStepsDefault->all()
            ));

        $user->warm_up_steps_default = $steps;
        $user->warm_up_defaults_scope = $data->warmUpDefaultsScope;
        // These columns are unsigned, so Larastan types them as `int<0, max>`; the Data
        // object already bounds them with `#[Min(1)]`/`#[Max(100)]`.
        $user->achievement_floor_default = $data->achievementFloorDefault === null ? null : max(0, $data->achievementFloorDefault);
        $user->progression_target_default = max(0, $data->progressionTargetDefault);
        $user->progression_style_default = $data->progressionStyleDefault;
        $user->progressive_mid_block_default = $data->progressiveMidBlockDefault;
        $user->deload_every_n_default = max(0, $data->deloadEveryNDefault);
        $user->save();

        return redirect()
            ->route('training.edit')
            ->with('success', 'Training defaults saved.');
    }

    public function reset(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->warm_up_steps_default = null;
        $user->save();

        return redirect()
            ->route('training.edit')
            ->with('success', 'Warm-up defaults reset to app fallback.');
    }
}
