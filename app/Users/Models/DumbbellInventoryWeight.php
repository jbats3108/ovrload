<?php

namespace App\Users\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

#[Fillable([
    'dumbbell_inventory_id',
    'weight_g',
    'position',
])]
class DumbbellInventoryWeight extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'weight_g' => 'integer',
            'position' => 'integer',
        ];
    }

    /** @return BelongsTo<DumbbellInventory, $this> */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(DumbbellInventory::class, 'dumbbell_inventory_id');
    }
}
