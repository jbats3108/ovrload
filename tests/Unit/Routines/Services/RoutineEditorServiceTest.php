<?php

namespace Tests\Unit\Routines\Services;

use App\ExerciseProfiles\Exceptions\ExerciseProfileNotEditableException;
use App\ExerciseProfiles\Models\ExerciseProfile;
use App\ExerciseProfiles\Services\ExerciseProfileRecipe;
use App\Exercises\Models\Exercise;
use App\Routines\Data\Editor\SyncRoutineBlockData;
use App\Routines\Data\Editor\SyncRoutineData;
use App\Routines\Data\Editor\SyncWarmUpData;
use App\Routines\Data\Editor\SyncWarmUpStepData;
use App\Routines\Exceptions\RoutineStaleException;
use App\Routines\Models\Routine;
use App\Routines\Services\RoutineBlockWriter;
use App\Routines\Services\RoutineEditorService;
use App\Shared\Enums\BlockType;
use App\Shared\Enums\PrescriptionMode;
use App\Shared\Enums\WarmUpWeightMode;
use App\Users\Enums\ProgressionStyle;
use App\Users\Enums\ProgressiveMidBlock;
use App\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Spatie\LaravelData\DataCollection;
use Tests\Helpers\RoutineEditorPayload;
use Tests\TestCase;

class RoutineEditorServiceTest extends TestCase
{
    use RefreshDatabase;

    private RoutineEditorService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(RoutineEditorService::class);
    }

    #[Test]
    public function sync_persists_name_blocks_weight_and_warm_ups(): void
    {
        $routine = Routine::factory()->create(['name' => 'Old']);
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'New Name',
            'deload_every_n' => 4,
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'working_weight_kg' => 80,
                    'prescribed_reps' => 6,
                    'warm_up' => [
                        'set_count' => 2,
                        'rest_seconds' => 60,
                        'steps' => [
                            ['percent' => 50, 'reps' => 5],
                            ['percent' => 75, 'reps' => 3],
                        ],
                    ],
                    'has_setup_after' => true,
                    'has_setup_after_warm_up' => true,
                ]),
            ],
        ]));

        $this->assertSame('New Name', $result->name);
        $this->assertSame(4, $result->deload_every_n);
        $this->assertCount(1, $result->blocks);
        $block = $result->blocks->first();
        // Setup-after-block is disabled on the final routine block to avoid an end-of-workout pause.
        $this->assertFalse($block->has_setup_after);
        $this->assertTrue($block->has_setup_after_warm_up);
        $this->assertSame(80000, $block->blockExercises->first()->working_weight_g);
        $steps = $block->warmUpSetGroup->warmUpSteps;
        $this->assertCount(2, $steps);
        $this->assertSame([1, 2], $steps->pluck('position')->all());
        $this->assertSame(50, $steps[0]->percent_of_working);
        $this->assertSame(5, $steps[0]->reps);
        $this->assertSame(75, $steps[1]->percent_of_working);
        $this->assertSame(3, $steps[1]->reps);
        $this->assertSame(1, $block->position);
    }

    #[Test]
    public function sync_persists_setup_after_on_warm_up_steps(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Warm-up setup',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'warm_up' => [
                        'set_count' => 2,
                        'rest_seconds' => 60,
                        'steps' => [
                            ['percent' => 40, 'reps' => 5, 'has_setup_after' => true],
                            ['percent' => 60, 'reps' => 3, 'has_setup_after' => false],
                        ],
                    ],
                ]),
            ],
        ]));

        $steps = $result->blocks->first()->warmUpSetGroup->warmUpSteps;
        $this->assertTrue($steps[0]->has_setup_after);
        $this->assertFalse($steps[1]->has_setup_after);
    }

    #[Test]
    public function sync_ignores_setup_after_on_the_final_block(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Final block setup',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, ['has_setup_after' => false]),
                RoutineEditorPayload::block($exercise->id, ['has_setup_after' => true]),
            ],
        ]));

        $blocks = $result->blocks->sortBy('position')->values();
        $this->assertFalse($blocks[0]->has_setup_after);
        $this->assertFalse($blocks[1]->has_setup_after);
        $this->assertSame([1, 2], $blocks->pluck('position')->all());
    }

    #[Test]
    public function sync_allows_blocks_with_no_warm_up_steps(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'No Warmups',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'warm_up' => ['set_count' => 0, 'rest_seconds' => 60, 'steps' => []],
                ]),
            ],
        ]));

        $this->assertCount(1, $result->blocks);
        $this->assertCount(0, $result->blocks->first()->warmUpSetGroup->warmUpSteps);
    }

    #[Test]
    public function sync_persists_fixed_weight_warm_up_steps(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Deadlift warm-up',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'warm_up' => [
                        'set_count' => 1,
                        'rest_seconds' => 60,
                        'steps' => [
                            ['mode' => 'fixed', 'weight_kg' => 60, 'reps' => 5],
                        ],
                    ],
                ]),
            ],
        ]));

        $step = $result->blocks->first()->warmUpSetGroup->warmUpSteps->first();
        $this->assertSame(WarmUpWeightMode::Fixed, $step->weight_mode);
        $this->assertNull($step->percent_of_working);
        $this->assertSame(60_000, $step->weight_g);
        $this->assertSame(5, $step->reps);
    }

    #[Test]
    public function sync_persists_dropset_recipes(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Dropset Finisher',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'working_weight_kg' => 20,
                    'prescribed_reps' => 12,
                    'working' => [
                        'set_count' => 2,
                        'rest_seconds' => 90,
                        'dropsets' => [
                            [
                                'set_index' => 1,
                                'segments' => [
                                    ['weight_kg' => 20],
                                    ['weight_kg' => 16],
                                    ['weight_kg' => 12],
                                    ['weight_kg' => 8],
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
        ]));

        $segments = $result->blocks->first()->workingSetGroup->dropsetSegments
            ->where('set_index', 1)
            ->sortBy('position')
            ->values();

        $this->assertCount(4, $segments);
        $this->assertSame([1, 2, 3, 4], $segments->pluck('position')->all());
        $this->assertSame([20000, 16000, 12000, 8000], $segments->pluck('weight_g')->all());
    }

    #[Test]
    public function sync_rejects_dropsets_on_supersets(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Dropsets are not supported on supersets.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Bad Superset',
            'blocks' => [
                [
                    'is_superset' => true,
                    'has_setup_after' => false,
                    'exercises' => [
                        [
                            'exercise_id' => $exerciseA->id,
                            'working_weight_kg' => 60,
                            'prescribed_reps' => 6,
                        ],
                        [
                            'exercise_id' => $exerciseB->id,
                            'working_weight_kg' => 40,
                            'prescribed_reps' => 8,
                        ],
                    ],
                    'working' => [
                        'set_count' => 2,
                        'rest_seconds' => 120,
                        'dropsets' => [
                            [
                                'set_index' => 0,
                                'segments' => [
                                    ['weight_kg' => 60],
                                    ['weight_kg' => 40],
                                ],
                            ],
                        ],
                    ],
                    'warm_up' => ['set_count' => 0, 'rest_seconds' => 60, 'steps' => []],
                ],
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_single_block_with_wrong_exercise_count(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('A non-superset must have exactly one exercise.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Bad Single',
            'blocks' => [
                [
                    'is_superset' => false,
                    'has_setup_after' => false,
                    'exercises' => [
                        [
                            'exercise_id' => $exerciseA->id,
                            'working_weight_kg' => 60,
                            'prescribed_reps' => 6,
                        ],
                        [
                            'exercise_id' => $exerciseB->id,
                            'working_weight_kg' => 40,
                            'prescribed_reps' => 8,
                        ],
                    ],
                    'working' => ['set_count' => 3, 'rest_seconds' => 120],
                    'warm_up' => ['set_count' => 0, 'rest_seconds' => 60, 'steps' => []],
                ],
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_superset_with_wrong_exercise_count(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('A superset must have exactly two exercises.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Bad Superset Count',
            'blocks' => [
                [
                    'is_superset' => true,
                    'has_setup_after' => false,
                    'exercises' => [
                        [
                            'exercise_id' => $exercise->id,
                            'working_weight_kg' => 60,
                            'prescribed_reps' => 6,
                        ],
                    ],
                    'working' => ['set_count' => 3, 'rest_seconds' => 120],
                    'warm_up' => ['set_count' => 0, 'rest_seconds' => 60, 'steps' => []],
                ],
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_dropset_with_fewer_than_two_segments(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('A dropset requires at least two segments.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Short Dropset',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'working' => [
                        'set_count' => 2,
                        'rest_seconds' => 90,
                        'dropsets' => [
                            [
                                'set_index' => 0,
                                'segments' => [
                                    ['weight_kg' => 20],
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_dropset_index_outside_set_count(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Dropset set index 2 is outside working set count 2.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Out Of Range',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'working' => [
                        'set_count' => 2,
                        'rest_seconds' => 90,
                        'dropsets' => [
                            [
                                'set_index' => 2,
                                'segments' => [
                                    ['weight_kg' => 20],
                                    ['weight_kg' => 16],
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_duplicate_dropset_indexes(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Duplicate dropset entry for set index 0.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Dup Dropset',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'working' => [
                        'set_count' => 2,
                        'rest_seconds' => 90,
                        'dropsets' => [
                            [
                                'set_index' => 0,
                                'segments' => [
                                    ['weight_kg' => 20],
                                    ['weight_kg' => 16],
                                ],
                            ],
                            [
                                'set_index' => 0,
                                'segments' => [
                                    ['weight_kg' => 18],
                                    ['weight_kg' => 14],
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_unavailable_exercise(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $routine = Routine::factory()->withUser($owner)->create();
        $foreignExercise = Exercise::factory()->create(['user_id' => $other->id]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains("Exercise {$foreignExercise->id} is not available for this routine.");

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Foreign Exercise',
            'blocks' => [
                RoutineEditorPayload::block($foreignExercise->id),
            ],
        ]));
    }

    #[Test]
    public function sync_clamps_warm_up_percent_and_reps_to_valid_range(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        // Build via from() then replace warm-up steps with an out-of-range direct instance
        // so Spatie Min/Max is bypassed and service clamp is exercised.
        $data = SyncRoutineData::from([
            'name' => 'Clamped',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'warm_up' => [
                        'set_count' => 1,
                        'rest_seconds' => 60,
                        'steps' => [
                            ['percent' => 50, 'reps' => 5],
                        ],
                    ],
                ]),
            ],
        ]);

        $block = $data->blocks->first();
        $overRange = new SyncWarmUpData(
            setCount: 1,
            restSeconds: 60,
            steps: new DataCollection(
                SyncWarmUpStepData::class,
                [new SyncWarmUpStepData(percent: 150, reps: 200)],
            ),
        );

        $clampedBlock = new SyncRoutineBlockData(
            isSuperset: $block->isSuperset,
            hasSetupAfter: $block->hasSetupAfter,
            exercises: $block->exercises,
            working: $block->working,
            warmUp: $overRange,
            hasSetupAfterWarmUp: $block->hasSetupAfterWarmUp,
        );

        $result = $this->service->sync($routine, new SyncRoutineData(
            name: 'Clamped',
            blocks: new DataCollection(
                SyncRoutineBlockData::class,
                [$clampedBlock],
            ),
        ));

        $step = $result->blocks->first()->warmUpSetGroup->warmUpSteps->first();
        $this->assertSame(100, $step->percent_of_working);
        $this->assertSame(100, $step->reps);
    }

    #[Test]
    public function sync_rejects_stale_expected_updated_at(): void
    {
        $routine = Routine::factory()->create(['name' => 'Old']);
        $exercise = Exercise::factory()->create();

        $this->expectException(RoutineStaleException::class);

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'New Name',
            'expected_updated_at' => now()->subMinute()->toIso8601String(),
            'blocks' => [
                RoutineEditorPayload::block($exercise->id),
            ],
        ]));
    }

    #[Test]
    public function sync_drops_shared_profile_when_the_exercise_is_custom(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->withUser($user)->create();
        $exercise = Exercise::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Custom exercise leftover shared',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'shared_profile_id' => $profile->id,
                    'shared_profile_fingerprint' => $profile->recipe()->sharedFingerprint(),
                    'exercise_profile_id' => null,
                    'exercise_profile_fingerprint' => null,
                    'prescribed_reps' => 8,
                    'working' => [
                        'set_count' => 3,
                        'rest_seconds' => 999,
                    ],
                ]),
            ],
        ]));

        $block = $result->blocks->firstOrFail();
        $this->assertNull($block->shared_exercise_profile_id);
        $this->assertNull($block->shared_profile_fingerprint);
        $this->assertNull($block->blockExercises->firstOrFail()->exercise_profile_id);
        $this->assertSame(999, $block->workingSetGroup->rest_seconds);
    }

    #[Test]
    public function sync_keeps_a_shared_profile_when_fixed_warm_up_steps_match(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->withUser($user)->create();
        $exercise = Exercise::factory()->create();
        $recipe = new ExerciseProfileRecipe(
            targetReps: 6,
            floorOverride: null,
            workingRestSeconds: 120,
            warmUpSteps: [
                ['mode' => 'fixed', 'weight_kg' => 60, 'reps' => 5],
            ],
        );
        $profile = ExerciseProfile::factory()->forUser($user)->withRecipe($recipe)->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Matching shared fixed warm-up',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'shared_profile_id' => $profile->id,
                    'shared_profile_fingerprint' => $profile->recipe()->sharedFingerprint(),
                    'exercise_profile_id' => $profile->id,
                    'exercise_profile_fingerprint' => $profile->recipe()->fingerprint(),
                    'prescribed_reps' => $profile->target_reps,
                    'floor_is_derived' => true,
                    'working' => [
                        'set_count' => 3,
                        'rest_seconds' => $profile->working_rest_seconds,
                    ],
                    'warm_up' => [
                        'set_count' => 1,
                        'rest_seconds' => 60,
                        'steps' => $profile->warmUpStepList(),
                    ],
                ]),
            ],
        ]));

        $block = $result->blocks->firstOrFail();
        $this->assertSame($profile->id, $block->shared_exercise_profile_id);
        $step = $block->warmUpSetGroup->warmUpSteps->firstOrFail();
        $this->assertSame(WarmUpWeightMode::Fixed, $step->weight_mode);
        $this->assertSame(60_000, $step->weight_g);
    }

    #[Test]
    public function sync_rejects_tampered_shared_values_when_the_profile_fingerprint_is_current(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->withUser($user)->create();
        $exercise = Exercise::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('The shared profile values no longer match this block.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Tampered shared profile values',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'shared_profile_id' => $profile->id,
                    'shared_profile_fingerprint' => $profile->recipe()->sharedFingerprint(),
                    'exercise_profile_id' => $profile->id,
                    'exercise_profile_fingerprint' => $profile->recipe()->fingerprint(),
                    'prescribed_reps' => $profile->target_reps,
                    'floor_is_derived' => true,
                    'working' => [
                        'set_count' => 3,
                        'rest_seconds' => 999,
                    ],
                    'warm_up' => [
                        'set_count' => count($profile->warm_up_steps),
                        'rest_seconds' => 60,
                        'steps' => $profile->warm_up_steps,
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_tampered_warm_up_mode_when_the_profile_fingerprint_is_current(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->withUser($user)->create();
        $exercise = Exercise::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('The shared profile values no longer match this block.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Tampered warm-up mode',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'shared_profile_id' => $profile->id,
                    'shared_profile_fingerprint' => $profile->recipe()->sharedFingerprint(),
                    'exercise_profile_id' => $profile->id,
                    'exercise_profile_fingerprint' => $profile->recipe()->fingerprint(),
                    'prescribed_reps' => $profile->target_reps,
                    'floor_is_derived' => true,
                    'working' => [
                        'set_count' => 3,
                        'rest_seconds' => $profile->working_rest_seconds,
                    ],
                    'warm_up' => [
                        'set_count' => 1,
                        'rest_seconds' => 60,
                        'steps' => [['mode' => 'bar', 'reps' => 5]],
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_tampered_exercise_values_when_the_profile_fingerprint_is_current(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->withUser($user)->create();
        $exercise = Exercise::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('The exercise profile values no longer match this exercise.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Tampered profile values',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'exercise_profile_id' => $profile->id,
                    'exercise_profile_fingerprint' => $profile->recipe()->fingerprint(),
                    'prescribed_reps' => 99,
                    'floor_is_derived' => true,
                    'working' => [
                        'set_count' => 3,
                        'rest_seconds' => $profile->working_rest_seconds,
                    ],
                    'warm_up' => [
                        'set_count' => count($profile->warm_up_steps),
                        'rest_seconds' => 60,
                        'steps' => $profile->warm_up_steps,
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_allows_an_outdated_profile_copy_with_matching_saved_values(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->withUser($user)->create();
        $exercise = Exercise::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create([
            'target_reps' => 6,
            'working_rest_seconds' => 120,
            'warm_up_steps' => [['percent' => 50, 'reps' => 5]],
        ]);
        $oldFingerprint = $profile->recipe()->fingerprint();

        $profile->update([
            'target_reps' => 10,
            'recipe_fingerprint' => $profile->recipe()->fingerprint(),
        ]);

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Outdated copy',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'exercise_profile_id' => $profile->id,
                    'exercise_profile_fingerprint' => $oldFingerprint,
                    'prescribed_reps' => 6,
                    'floor_is_derived' => true,
                    'shared_profile_id' => $profile->id,
                    'shared_profile_fingerprint' => $profile->fresh()->recipe()->sharedFingerprint(),
                    'working' => [
                        'set_count' => 3,
                        'rest_seconds' => 120,
                    ],
                    'warm_up' => [
                        'set_count' => 1,
                        'rest_seconds' => 60,
                        'steps' => [['percent' => 50, 'reps' => 5]],
                    ],
                ]),
            ],
        ]));

        $savedExercise = $result->blocks->firstOrFail()->blockExercises->firstOrFail();
        $this->assertSame(6, $savedExercise->prescribed_reps);
        $this->assertSame($oldFingerprint, $savedExercise->exercise_profile_fingerprint);
    }

    #[Test]
    public function sync_creates_valid_circuit_block_with_mixed_reps_and_duration(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit Routine',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'working_weight_kg' => 50, 'prescription_mode' => 'reps', 'prescribed_reps' => 12],
                    ['exercise_id' => $exerciseB->id, 'working_weight_kg' => 10, 'prescription_mode' => 'duration', 'prescribed_duration_seconds' => 45],
                    ['exercise_id' => $exerciseA->id, 'working_weight_kg' => 0, 'prescription_mode' => 'reps', 'prescribed_reps' => 15],
                ], [
                    'stage_rest_seconds' => 20,
                    'working' => ['set_count' => 4, 'rest_seconds' => 75],
                ]),
            ],
        ]));

        $block = $result->blocks->firstOrFail();
        $this->assertSame(BlockType::Circuit, $block->type);
        $this->assertTrue($block->isCircuit());
        $this->assertFalse($block->is_superset);
        $this->assertSame(20, $block->stage_rest_seconds);
        $this->assertNull($block->warmUpSetGroup);

        $workingGroup = $block->workingSetGroup;
        $this->assertNotNull($workingGroup);
        $this->assertSame(4, $workingGroup->set_count);
        $this->assertSame(75, $workingGroup->rest_seconds);

        $exercises = $block->blockExercises;
        $this->assertCount(3, $exercises);

        $this->assertSame($exerciseA->id, $exercises[0]->exercise_id);
        $this->assertSame(PrescriptionMode::Reps, $exercises[0]->prescription_mode);
        $this->assertSame(12, $exercises[0]->prescribed_reps);
        $this->assertNull($exercises[0]->prescribed_duration_seconds);
        $this->assertSame(50000, $exercises[0]->working_weight_g);

        $this->assertSame($exerciseB->id, $exercises[1]->exercise_id);
        $this->assertSame(PrescriptionMode::Duration, $exercises[1]->prescription_mode);
        $this->assertSame(45, $exercises[1]->prescribed_duration_seconds);
        $this->assertNull($exercises[1]->prescribed_reps);
        $this->assertSame(10000, $exercises[1]->working_weight_g);

        // Third exercise is duplicate of exerciseA, confirming duplicate exercises work
        $this->assertSame($exerciseA->id, $exercises[2]->exercise_id);
        $this->assertSame(PrescriptionMode::Reps, $exercises[2]->prescription_mode);
        $this->assertSame(15, $exercises[2]->prescribed_reps);
    }

    #[Test]
    public function sync_accepts_one_and_two_station_circuits(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();

        $oneStation = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'One Station Circuit',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([$exerciseA->id]),
            ],
        ]));
        $this->assertCount(1, $oneStation->blocks->firstOrFail()->blockExercises);

        $twoStation = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Two Station Circuit',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([$exerciseA->id, $exerciseB->id]),
            ],
        ]));
        $this->assertCount(2, $twoStation->blocks->firstOrFail()->blockExercises);
    }

    #[Test]
    public function sync_creates_timed_single_block(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Timed Plank',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'working_weight_kg' => 0,
                    'prescription_mode' => 'duration',
                    'prescribed_duration_seconds' => 60,
                    'prescribed_reps' => null,
                ]),
            ],
        ]));

        $row = $result->blocks->firstOrFail()->blockExercises->firstOrFail();
        $this->assertSame(PrescriptionMode::Duration, $row->prescription_mode);
        $this->assertSame(60, $row->prescribed_duration_seconds);
        $this->assertNull($row->prescribed_reps);
    }

    #[Test]
    public function sync_rejects_timed_exercises_on_supersets(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Timed exercises are not supported on supersets.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Timed Superset',
            'blocks' => [
                [
                    'is_superset' => true,
                    'has_setup_after' => false,
                    'exercises' => [
                        [
                            'exercise_id' => $exerciseA->id,
                            'working_weight_kg' => 0,
                            'prescription_mode' => 'duration',
                            'prescribed_duration_seconds' => 30,
                            'prescribed_reps' => null,
                        ],
                        [
                            'exercise_id' => $exerciseB->id,
                            'working_weight_kg' => 40,
                            'prescribed_reps' => 8,
                        ],
                    ],
                    'working' => ['set_count' => 2, 'rest_seconds' => 120],
                    'warm_up' => ['set_count' => 0, 'rest_seconds' => 60, 'steps' => []],
                ],
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_dropsets_on_timed_singles(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Dropsets are not supported on timed exercises.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Timed With Dropset',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'prescription_mode' => 'duration',
                    'prescribed_duration_seconds' => 30,
                    'prescribed_reps' => null,
                    'working' => [
                        'set_count' => 3,
                        'rest_seconds' => 60,
                        'dropsets' => [
                            [
                                'set_index' => 0,
                                'segments' => [
                                    ['weight_kg' => 0],
                                    ['weight_kg' => 0],
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_progression_target_on_timed_single(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Automatic progression targets are not supported on timed exercises.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Timed Progression',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'prescription_mode' => 'duration',
                    'prescribed_duration_seconds' => 30,
                    'prescribed_reps' => null,
                    'progression_target' => 12,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_achievement_floor_on_timed_single(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Achievement floor overrides are not supported on timed exercises.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Timed Floor',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'prescription_mode' => 'duration',
                    'prescribed_duration_seconds' => 30,
                    'prescribed_reps' => null,
                    'achievement_floor' => 8,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_dropsets_on_circuits(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Dropsets are not supported on circuits.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit With Dropset',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([$exerciseA->id, $exerciseB->id, $exerciseC->id], [
                    'working' => [
                        'set_count' => 3,
                        'rest_seconds' => 60,
                        'dropsets' => [
                            [
                                'set_index' => 0,
                                'segments' => [
                                    ['weight_kg' => 20],
                                    ['weight_kg' => 15],
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_warm_up_steps_on_circuits(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Warm-up steps are not supported on circuits.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit With Warmup',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([$exerciseA->id, $exerciseB->id, $exerciseC->id], [
                    'warm_up' => [
                        'set_count' => 1,
                        'rest_seconds' => 60,
                        'steps' => [['mode' => 'percent', 'percent' => 50, 'reps' => 5, 'has_setup_after' => false]],
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_shared_profile_on_circuits(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->withUser($user)->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Shared exercise profiles are not supported on circuits.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit With Shared Profile',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([$exerciseA->id, $exerciseB->id, $exerciseC->id], [
                    'shared_profile_id' => $profile->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_exercise_profile_on_circuit_exercise(): void
    {
        $user = User::factory()->create();
        $routine = Routine::factory()->withUser($user)->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Exercise profiles are not supported on circuits.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit Exercise Profile',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'exercise_profile_id' => $profile->id],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_deload_alternate_on_circuit_exercise(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();
        $alternate = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Deload alternate exercises are not supported on circuits.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit Deload Alternate',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    [
                        'exercise_id' => $exerciseA->id,
                        'deload_exercise_id' => $alternate->id,
                        'deload_working_weight_kg' => 20,
                    ],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_progression_target_on_circuit_exercise(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Automatic progression targets are not supported on circuits.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit Progression Target',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'progression_target' => 12],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_achievement_floor_on_circuit_exercise(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Achievement floor overrides are not supported on circuits.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit Achievement Floor',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'achievement_floor' => 8],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_timed_exercise_without_duration(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Timed exercises require a duration of at least 1 second.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit No Duration',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'prescription_mode' => 'duration', 'prescribed_duration_seconds' => null],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_rep_exercise_without_prescribed_reps(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Rep-based exercises require prescribed reps of at least 1.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit No Reps',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'prescription_mode' => 'reps', 'prescribed_reps' => null],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_accepts_matching_expected_updated_at(): void
    {
        $routine = Routine::factory()->create(['name' => 'Old']);
        $exercise = Exercise::factory()->create();
        $expected = $routine->fresh()->updated_at?->toIso8601String();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Fresh Name',
            'expected_updated_at' => $expected,
            'blocks' => [
                RoutineEditorPayload::block($exercise->id),
            ],
        ]));

        $this->assertSame('Fresh Name', $result->name);
    }

    #[Test]
    public function sync_keeps_existing_deload_every_n_when_omitted(): void
    {
        $routine = Routine::factory()->create([
            'deload_every_n' => 5,
        ]);
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Keep Deload Every N',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id),
            ],
        ]));

        $this->assertSame(5, $result->deload_every_n);
    }

    #[Test]
    public function sync_persists_progression_style_and_mid_block(): void
    {
        $routine = Routine::factory()->create([
            'progression_style' => ProgressionStyle::StraightSets,
            'progressive_mid_block' => ProgressiveMidBlock::Ask,
        ]);
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Progressive',
            'progression_style' => ProgressionStyle::ProgressiveOverload->value,
            'progressive_mid_block' => ProgressiveMidBlock::Auto->value,
            'blocks' => [
                RoutineEditorPayload::block($exercise->id),
            ],
        ]));

        $this->assertSame(ProgressionStyle::ProgressiveOverload, $result->progression_style);
        $this->assertSame(ProgressiveMidBlock::Auto, $result->progressive_mid_block);
    }

    #[Test]
    public function sync_keeps_existing_progression_style_when_omitted(): void
    {
        $routine = Routine::factory()->create([
            'progression_style' => ProgressionStyle::ProgressiveOverload,
            'progressive_mid_block' => ProgressiveMidBlock::Auto,
        ]);
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Keep Progression',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id),
            ],
        ]));

        $this->assertSame(ProgressionStyle::ProgressiveOverload, $result->progression_style);
        $this->assertSame(ProgressiveMidBlock::Auto, $result->progressive_mid_block);
    }

    #[Test]
    public function sync_defaults_circuit_stage_rest_and_clears_warm_up_setup(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Circuit Defaults',
            'blocks' => [
                RoutineEditorPayload::circuitBlock(
                    [$exerciseA->id, $exerciseB->id, $exerciseC->id],
                    [
                        'stage_rest_seconds' => null,
                        'has_setup_after_warm_up' => true,
                    ],
                ),
            ],
        ]));

        $block = $result->blocks->firstOrFail();
        $this->assertSame(15, $block->stage_rest_seconds);
        $this->assertFalse($block->has_setup_after_warm_up);
    }

    #[Test]
    public function sync_accepts_one_second_duration_and_rejects_zero(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $ok = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'One Second',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'prescription_mode' => 'duration', 'prescribed_duration_seconds' => 1],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
        $this->assertSame(1, $ok->blocks->firstOrFail()->blockExercises->firstOrFail()->prescribed_duration_seconds);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Timed exercises require a duration of at least 1 second.');

        $this->service->sync($routine->fresh(), SyncRoutineData::from([
            'name' => 'Zero Seconds',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'prescription_mode' => 'duration', 'prescribed_duration_seconds' => 0],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_accepts_one_rep_and_rejects_zero_reps(): void
    {
        $routine = Routine::factory()->create();
        $exerciseA = Exercise::factory()->create();
        $exerciseB = Exercise::factory()->create();
        $exerciseC = Exercise::factory()->create();

        $ok = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'One Rep',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'prescription_mode' => 'reps', 'prescribed_reps' => 1],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
        $this->assertSame(1, $ok->blocks->firstOrFail()->blockExercises->firstOrFail()->prescribed_reps);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Rep-based exercises require prescribed reps of at least 1.');

        $this->service->sync($routine->fresh(), SyncRoutineData::from([
            'name' => 'Zero Reps',
            'blocks' => [
                RoutineEditorPayload::circuitBlock([
                    ['exercise_id' => $exerciseA->id, 'prescription_mode' => 'reps', 'prescribed_reps' => 0],
                    $exerciseB->id,
                    $exerciseC->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_unavailable_deload_exercise(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $routine = Routine::factory()->withUser($owner)->create();
        $exercise = Exercise::factory()->create();
        $foreignDeload = Exercise::factory()->custom($other)->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains("Exercise {$foreignDeload->id} is not available for this routine.");

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Bad Deload',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'deload_exercise_id' => $foreignDeload->id,
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_another_users_exercise_profile(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $routine = Routine::factory()->withUser($owner)->create();
        $exercise = Exercise::factory()->create();
        $foreignProfile = ExerciseProfile::factory()->forUser($other)->create();

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Foreign Profile',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'exercise_profile_id' => $foreignProfile->id,
                    'exercise_profile_fingerprint' => $foreignProfile->recipe()->fingerprint(),
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_rejects_duplicate_dropset_set_indexes(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('Duplicate dropset entry for set index 0.');

        $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Duplicate Dropsets',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'working' => [
                        'set_count' => 2,
                        'rest_seconds' => 90,
                        'dropsets' => [
                            [
                                'set_index' => 0,
                                'segments' => [
                                    ['weight_kg' => 20],
                                    ['weight_kg' => 16],
                                ],
                            ],
                            [
                                'set_index' => 0,
                                'segments' => [
                                    ['weight_kg' => 18],
                                    ['weight_kg' => 14],
                                ],
                            ],
                        ],
                    ],
                ]),
            ],
        ]));
    }

    #[Test]
    public function sync_persists_minimum_warm_up_percent_and_reps(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Min Warm-up',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'warm_up' => [
                        'set_count' => 1,
                        'rest_seconds' => 60,
                        'steps' => [
                            ['percent' => 1, 'reps' => 1],
                        ],
                    ],
                ]),
            ],
        ]));

        $step = $result->blocks->first()->warmUpSetGroup->warmUpSteps->first();
        $this->assertSame(1, $step->percent_of_working);
        $this->assertSame(1, $step->reps);
        $this->assertSame(1, $step->position);
    }

    #[Test]
    public function sync_persists_setup_after_on_a_non_final_block(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $result = $this->service->sync($routine, SyncRoutineData::from([
            'name' => 'Non-final setup',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, ['has_setup_after' => true]),
                RoutineEditorPayload::block($exercise->id, ['has_setup_after' => false]),
            ],
        ]));

        $blocks = $result->blocks->sortBy('position')->values();
        $this->assertTrue($blocks[0]->has_setup_after);
        $this->assertFalse($blocks[1]->has_setup_after);
    }

    #[Test]
    public function block_writer_defaults_is_last_block_to_false(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();
        $blockData = SyncRoutineBlockData::from(RoutineEditorPayload::block($exercise->id, [
            'has_setup_after' => true,
        ]));

        app(RoutineBlockWriter::class)->create($routine, 1, $blockData);

        $this->assertTrue($routine->fresh(['blocks'])->blocks->first()->has_setup_after);
    }

    #[Test]
    public function sync_ignores_weight_kg_on_percent_warm_up_steps(): void
    {
        $routine = Routine::factory()->create();
        $exercise = Exercise::factory()->create();

        $data = SyncRoutineData::from([
            'name' => 'Percent ignores kg',
            'blocks' => [
                RoutineEditorPayload::block($exercise->id, [
                    'warm_up' => [
                        'set_count' => 1,
                        'rest_seconds' => 60,
                        'steps' => [
                            ['percent' => 50, 'reps' => 5],
                        ],
                    ],
                ]),
            ],
        ]);

        $block = $data->blocks->first();
        $steps = new SyncWarmUpData(
            setCount: 1,
            restSeconds: 60,
            steps: new DataCollection(
                SyncWarmUpStepData::class,
                [
                    new SyncWarmUpStepData(
                        mode: WarmUpWeightMode::Percent,
                        percent: 50,
                        weightKg: 60.0,
                        reps: 5,
                    ),
                ],
            ),
        );

        $result = $this->service->sync($routine, new SyncRoutineData(
            name: 'Percent ignores kg',
            blocks: new DataCollection(
                SyncRoutineBlockData::class,
                [new SyncRoutineBlockData(
                    isSuperset: $block->isSuperset,
                    hasSetupAfter: $block->hasSetupAfter,
                    exercises: $block->exercises,
                    working: $block->working,
                    warmUp: $steps,
                    hasSetupAfterWarmUp: $block->hasSetupAfterWarmUp,
                )],
            ),
        ));

        $step = $result->blocks->first()->warmUpSetGroup->warmUpSteps->first();
        $this->assertSame(WarmUpWeightMode::Percent, $step->weight_mode);
        $this->assertSame(50, $step->percent_of_working);
        $this->assertNull($step->weight_g);
    }
}
