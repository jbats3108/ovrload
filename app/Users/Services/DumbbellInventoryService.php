<?php

namespace App\Users\Services;

use App\Users\Data\UpdateDumbbellInventoryData;
use App\Users\Models\DumbbellInventory;
use App\Users\Models\DumbbellInventoryWeight;
use App\Users\Models\User;
use Illuminate\Support\Facades\DB;

class DumbbellInventoryService
{
    /**
     * Ascending grams; an absent rack reads as an empty list rather than creating a row.
     *
     * @return array{weights_g: list<int>}
     */
    public function payloadFor(User $user): array
    {
        $inventory = $user->dumbbellInventory()->with('weights')->first();

        if ($inventory === null) {
            return ['weights_g' => []];
        }

        return [
            'weights_g' => array_values($inventory->weights
                ->sortBy('weight_g')
                ->map(static fn (DumbbellInventoryWeight $weight): int => $weight->weight_g)
                ->all()),
        ];
    }

    public function upsert(User $user, UpdateDumbbellInventoryData $data): DumbbellInventory
    {
        return DB::transaction(function () use ($user, $data): DumbbellInventory {
            // Serialize create-per-user; user_id is unique so a lock is required.
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $inventory = $user->dumbbellInventory()->first();
            if ($inventory === null) {
                $inventory = DumbbellInventory::create([
                    'user_id' => $user->id,
                    'name' => DumbbellInventory::DEFAULT_NAME,
                ]);
            }

            $inventory->weights()->delete();

            foreach ($data->sortedWeightsGrams() as $position => $weightG) {
                DumbbellInventoryWeight::create([
                    'dumbbell_inventory_id' => $inventory->id,
                    'weight_g' => $weightG,
                    'position' => $position,
                ]);
            }

            return $inventory->fresh(['weights']) ?? $inventory;
        });
    }
}
