<?php

namespace Tests\Unit\Users\Services;

use App\Users\Data\UpdateDumbbellInventoryData;
use App\Users\Models\DumbbellInventory;
use App\Users\Models\User;
use App\Users\Services\DumbbellInventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DumbbellInventoryServiceTest extends TestCase
{
    use RefreshDatabase;

    private DumbbellInventoryService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(DumbbellInventoryService::class);
    }

    #[Test]
    public function payload_for_returns_an_empty_list_without_creating_a_rack(): void
    {
        $user = User::factory()->create();

        $this->assertSame(['weights_g' => []], $this->service->payloadFor($user));
        $this->assertSame(0, DumbbellInventory::query()->count());
    }

    #[Test]
    public function upsert_sorts_and_replaces_weights(): void
    {
        $user = User::factory()->create();

        $this->service->upsert($user, UpdateDumbbellInventoryData::from([
            'weights' => [
                ['weight_g' => 30000],
                ['weight_g' => 500],
                ['weight_g' => 10000],
            ],
        ]));

        $this->assertSame(
            ['weights_g' => [500, 10000, 30000]],
            $this->service->payloadFor($user),
        );

        $this->service->upsert($user, UpdateDumbbellInventoryData::from([
            'weights' => [['weight_g' => 20000]],
        ]));

        $this->assertSame(['weights_g' => [20000]], $this->service->payloadFor($user));
        $this->assertSame(1, DumbbellInventory::query()->count());
    }

    #[Test]
    public function upsert_collapses_duplicate_weights(): void
    {
        $user = User::factory()->create();

        $data = UpdateDumbbellInventoryData::from([
            'weights' => [
                ['weight_g' => 1000],
                ['weight_g' => 1000],
                ['weight_g' => 2000],
            ],
        ]);

        $this->assertTrue($data->hasDuplicateWeights());
        $this->assertSame([1000, 2000], $data->sortedWeightsGrams());

        $this->service->upsert($user, $data);

        $this->assertSame(['weights_g' => [1000, 2000]], $this->service->payloadFor($user));
    }

    #[Test]
    public function upsert_clears_the_rack_when_weights_are_omitted(): void
    {
        $user = User::factory()->create();

        $this->service->upsert($user, UpdateDumbbellInventoryData::from([
            'weights' => [['weight_g' => 1000]],
        ]));

        $this->service->upsert($user, UpdateDumbbellInventoryData::from([]));

        $this->assertSame(['weights_g' => []], $this->service->payloadFor($user));
    }
}
