<?php

namespace App\MuscleGroups\Models;

use App\Shared\Traits\HasName;
use App\Shared\Traits\HasSlug;
use Database\Factories\MuscleGroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'name',
    'slug',
])]
#[UseFactory(MuscleGroupFactory::class)]
class MuscleGroup extends Model
{
    /** @use HasFactory<MuscleGroupFactory> */
    use HasFactory;

    use HasName;
    use HasSlug;
    use SoftDeletes;
}
