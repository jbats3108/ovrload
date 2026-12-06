<?php

namespace Tests\Unit\Workouts\Services;

use App\Workouts\Exceptions\WorkoutServiceException;
use App\Workouts\Models\WorkoutSet;
use App\Workouts\Models\WorkoutSetSegment;
use App\Workouts\Services\WorkoutService;
use App\Workouts\Services\WorkoutSetLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class WorkoutSetLoggerTest extends TestCase
{
    use RefreshDatabase;

    private WorkoutSetLogger $logger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logger = new WorkoutSetLogger;
    }

    #[Test]
    public function it_logs_a_reps_set_and_defaults_a_missing_weight_to_zero(): void
    {
        $set = WorkoutSet::factory()->create();

        $this->logger->applyLoggedValues($set, reps: 8);
        $set->save();

        $fresh = $set->fresh();

        $this->assertFalse($fresh->is_skipped);
        $this->assertSame(8, $fresh->reps);
        $this->assertSame(0, $fresh->weight_g);
        $this->assertNull($fresh->duration_seconds);
        $this->assertNull($fresh->note);
        $this->assertCount(0, $fresh->segments);
    }

    #[Test]
    public function it_clamps_negative_values_to_zero(): void
    {
        $set = WorkoutSet::factory()->create();

        $this->logger->applyLoggedValues($set, reps: -5, weightGrams: -1);
        $set->save();

        $fresh = $set->fresh();

        // `reps` and `weight_g` are unsigned columns; negatives cannot be stored as-is.
        $this->assertSame(0, $fresh->reps);
        $this->assertSame(0, $fresh->weight_g);
    }

    #[Test]
    public function it_drops_reps_when_a_duration_is_logged(): void
    {
        $set = WorkoutSet::factory()->create();

        $this->logger->applyLoggedValues($set, reps: 12, durationSeconds: 45, weightGrams: 30_000);
        $set->save();

        $fresh = $set->fresh();

        $this->assertNull($fresh->reps);
        $this->assertSame(45, $fresh->duration_seconds);
        $this->assertSame(30_000, $fresh->weight_g);
    }

    #[Test]
    public function it_logs_a_weight_and_plate_stack(): void
    {
        $set = WorkoutSet::factory()->create();

        $plateStack = [
            'bar_g' => 20_000,
            'per_side' => [
                ['denomination_g' => 20_000, 'count' => 2],
            ],
        ];

        $this->logger->applyLoggedValues($set, reps: 5, weightGrams: 100_000, plateStack: $plateStack);
        $set->save();

        $fresh = $set->fresh();

        $this->assertSame(100_000, $fresh->weight_g);
        $this->assertSame($plateStack, $fresh->plate_stack);
    }

    #[Test]
    public function it_defaults_completed_at_to_now_when_no_timestamp_is_given(): void
    {
        $set = WorkoutSet::factory()->create();

        $before = now()->subSecond();
        $this->logger->applyLoggedValues($set, reps: 5);
        $set->save();
        $after = now()->addSecond();

        $completedAt = $set->fresh()->completed_at;

        $this->assertNotNull($completedAt);
        $this->assertTrue($completedAt->between($before, $after));
    }

    #[Test]
    public function it_uses_the_given_completed_at_timestamp(): void
    {
        $set = WorkoutSet::factory()->create();

        $this->logger->applyLoggedValues($set, reps: 5, completedAt: Carbon::parse('2026-02-03 04:05:06'));
        $set->save();

        $this->assertSame('2026-02-03 04:05:06', $set->fresh()->completed_at?->toDateTimeString());
    }

    #[Test]
    public function it_trims_notes_and_stores_blank_notes_as_null(): void
    {
        $trimmed = WorkoutSet::factory()->create();
        $blank = WorkoutSet::factory()->create();

        $this->logger->applyLoggedValues($trimmed, reps: 5, note: '  felt heavy  ');
        $trimmed->save();

        $this->logger->applyLoggedValues($blank, reps: 5, note: '   ');
        $blank->save();

        $this->assertSame('felt heavy', $trimmed->fresh()->note);
        $this->assertNull($blank->fresh()->note);
    }

    #[Test]
    public function it_clears_blank_notes_on_a_previously_noted_set(): void
    {
        $set = WorkoutSet::factory()->create(['note' => 'old note']);

        $this->logger->applyLoggedValues($set, reps: 5);
        $set->save();

        $this->assertNull($set->fresh()->note);
    }

    #[Test]
    public function it_logs_a_dropset_and_clears_weight_duration_and_plate_stack(): void
    {
        $set = WorkoutSet::factory()->create([
            'weight_g' => 80_000,
            'duration_seconds' => 30,
            'plate_stack' => ['bar_g' => 20_000, 'per_side' => []],
        ]);
        $this->addSegments($set, [80_000, 60_000]);

        $this->logger->applyLoggedValues($set, reps: 8, segmentWeightGrams: [90_000, 85_000, 80_000]);
        $set->save();

        $fresh = $set->fresh(['segments']);

        $this->assertSame(8, $fresh->reps);
        $this->assertNull($fresh->weight_g);
        $this->assertNull($fresh->duration_seconds);
        $this->assertNull($fresh->plate_stack);
        $this->assertSame([1, 2, 3], $fresh->segments->pluck('position')->all());
        $this->assertSame([90_000, 85_000, 80_000], $fresh->segments->pluck('weight_g')->all());
    }

    #[Test]
    public function it_rejects_a_segment_list_with_fewer_than_two_segments(): void
    {
        $set = WorkoutSet::factory()->create();

        $this->expectException(WorkoutServiceException::class);
        $this->expectExceptionMessageIsOrContains(WorkoutService::DROPSET_REQUIRES_SEGMENTS_ERROR);

        $this->logger->applyLoggedValues($set, reps: 8, segmentWeightGrams: [90_000]);
    }

    #[Test]
    public function it_rejects_logging_a_planned_dropset_without_segments(): void
    {
        $set = WorkoutSet::factory()->create();
        $this->addSegments($set, [80_000, 60_000]);

        $this->expectException(WorkoutServiceException::class);
        $this->expectExceptionMessageIsOrContains(WorkoutService::PLANNED_DROPSET_REQUIRES_SEGMENTS_ERROR);

        $this->logger->applyLoggedValues($set->load('segments'), reps: 8);
    }

    #[Test]
    public function it_replaces_existing_segments_by_default(): void
    {
        $set = WorkoutSet::factory()->create();
        $this->addSegments($set, [80_000, 60_000]);
        $replacedIds = $set->segments()->pluck('id')->all();

        $this->logger->applyLoggedValues($set, reps: 8, segmentWeightGrams: [90_000, 85_000]);
        $set->save();

        $this->assertSame(0, WorkoutSetSegment::query()->whereIn('id', $replacedIds)->count());
        $this->assertSame([90_000, 85_000], $set->fresh(['segments'])->segments->pluck('weight_g')->all());
    }

    #[Test]
    public function it_does_not_delete_existing_segments_when_delete_existing_segments_is_false(): void
    {
        $set = WorkoutSet::factory()->create();
        $keptIds = $this->addSegmentsAtPositions($set, [3 => 80_000, 4 => 60_000]);

        $this->logger->applyLoggedValues(
            $set,
            reps: 8,
            segmentWeightGrams: [90_000, 85_000],
            deleteExistingSegments: false,
        );
        $set->save();

        $this->assertSame(2, WorkoutSetSegment::query()->whereIn('id', $keptIds)->count());

        $segments = WorkoutSetSegment::query()
            ->where('workout_set_id', $set->id)
            ->orderBy('position')
            ->get(['position', 'weight_g']);

        // New segments reuse positions 1..n, so they sort ahead of the kept rows at 3 and 4.
        $this->assertSame([1, 2, 3, 4], $segments->pluck('position')->all());
        $this->assertSame([90_000, 85_000, 80_000, 60_000], $segments->pluck('weight_g')->all());
    }

    #[Test]
    public function it_clears_logged_values_and_segments_when_the_set_is_skipped(): void
    {
        $set = WorkoutSet::factory()->create([
            'reps' => 8,
            'duration_seconds' => 30,
            'weight_g' => 80_000,
            'plate_stack' => ['bar_g' => 20_000, 'per_side' => []],
            'note' => 'keep me',
        ]);
        $this->addSegments($set, [80_000, 60_000]);

        $this->logger->applyLoggedValues($set, completedAt: Carbon::parse('2026-02-03 04:05:06'), isSkipped: true);
        $set->save();

        $fresh = $set->fresh(['segments']);

        $this->assertTrue($fresh->is_skipped);
        $this->assertNull($fresh->reps);
        $this->assertNull($fresh->duration_seconds);
        $this->assertNull($fresh->weight_g);
        $this->assertNull($fresh->plate_stack);
        $this->assertNull($fresh->note);
        $this->assertSame('2026-02-03 04:05:06', $fresh->completed_at?->toDateTimeString());
        $this->assertCount(0, $fresh->segments);
    }

    /**
     * @param  list<int>  $weights
     */
    private function addSegments(WorkoutSet $set, array $weights): void
    {
        $weightsByPosition = [];

        foreach ($weights as $index => $weightG) {
            $weightsByPosition[$index + 1] = $weightG;
        }

        $this->addSegmentsAtPositions($set, $weightsByPosition);
    }

    /**
     * @param  array<int, int>  $weightsByPosition
     * @return list<int>
     */
    private function addSegmentsAtPositions(WorkoutSet $set, array $weightsByPosition): array
    {
        $ids = [];

        foreach ($weightsByPosition as $position => $weightG) {
            $ids[] = WorkoutSetSegment::create([
                'workout_set_id' => $set->id,
                'position' => $position,
                'weight_g' => $weightG,
            ])->id;
        }

        return $ids;
    }
}
