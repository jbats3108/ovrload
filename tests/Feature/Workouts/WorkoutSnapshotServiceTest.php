<?php

namespace Tests\Feature\Workouts;

use App\Routines\Models\Routine;
use App\Routines\Models\RoutineDropsetSegment;
use App\Workouts\Data\History\StoreHistoricalBlockData;
use App\Workouts\Exceptions\WorkoutServiceException;
use App\Workouts\Models\Workout;
use App\Workouts\Services\WorkoutService;
use App\Workouts\Services\WorkoutSnapshotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Helpers\SeedsPlayableRoutineBlock;
use Tests\TestCase;

class WorkoutSnapshotServiceTest extends TestCase
{
    use RefreshDatabase;
    use SeedsPlayableRoutineBlock;

    private WorkoutSnapshotService $snapshotService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->snapshotService = app(WorkoutSnapshotService::class);
    }

    #[Test]
    public function it_rejects_a_single_segment_list_when_logging_a_historical_set(): void
    {
        [$workout, $routine] = $this->playableHistoricalWorkout();

        $this->expectException(WorkoutServiceException::class);
        $this->expectExceptionMessageIsOrContains(WorkoutService::DROPSET_REQUIRES_SEGMENTS_ERROR);

        $this->logHistoricalSets($workout, $routine, [['weight_kg' => 20]]);
    }

    #[Test]
    public function it_rejects_a_planned_dropset_logged_with_a_single_segment(): void
    {
        [$workout, $routine] = $this->playableHistoricalWorkout(withPlannedDropset: true);

        $this->expectException(WorkoutServiceException::class);
        $this->expectExceptionMessageIsOrContains(WorkoutService::PLANNED_DROPSET_REQUIRES_SEGMENTS_ERROR);

        $this->logHistoricalSets($workout, $routine, [['weight_kg' => 20]]);
    }

    #[Test]
    public function it_logs_a_two_segment_historical_dropset(): void
    {
        [$workout, $routine] = $this->playableHistoricalWorkout();

        $this->logHistoricalSets($workout, $routine, [['weight_kg' => 20], ['weight_kg' => 15]]);

        $set = $this->firstWorkingSet($workout->id)->load('segments');

        $this->assertTrue($set->isDropset());
        $this->assertSame([20_000, 15_000], $set->segments->pluck('weight_g')->all());
        $this->assertSame(8, $set->reps);
        $this->assertNull($set->weight_g);
    }

    /**
     * @param  list<array{weight_kg: float}>  $segments
     */
    private function logHistoricalSets(Workout $workout, Routine $routine, array $segments): void
    {
        $this->snapshotService->applyHistoricalSetLogs(
            $workout,
            [
                StoreHistoricalBlockData::from([
                    'position' => 1,
                    'working_set_count' => 1,
                    'sets' => [
                        [
                            'exercise_position' => 1,
                            'set_index' => 0,
                            'reps' => 8,
                            'segments' => $segments,
                        ],
                    ],
                ]),
            ],
            $routine->blocks->keyBy('position'),
            now(),
        );
    }

    /**
     * Mirrors createHistoricalWorkout: segments are eagerly loaded so a planned dropset is still
     * recognised after applyHistoricalSetLogs clears the set's segments.
     *
     * @return array{0: Workout, 1: Routine}
     */
    private function playableHistoricalWorkout(bool $withPlannedDropset = false): array
    {
        $routine = Routine::factory()->create();
        [$working] = $this->seedPlayableRoutineBlock($routine, setCount: 1, restSeconds: null);

        if ($withPlannedDropset) {
            foreach ([1 => 20_000, 2 => 15_000] as $position => $weightG) {
                RoutineDropsetSegment::create([
                    'routine_set_group_id' => $working->id,
                    'set_index' => 0,
                    'position' => $position,
                    'weight_g' => $weightG,
                ]);
            }
        }

        $workout = app(WorkoutService::class)->createWorkout($routine);
        $workout->load(['blocks.blockExercises', 'blocks.setGroups.sets.segments']);

        return [$workout, $routine->load(['blocks.blockExercises'])];
    }
}
