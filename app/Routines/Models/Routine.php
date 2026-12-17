<?php

namespace App\Routines\Models;

use App\ExerciseProfiles\Models\ExerciseProfile;
use App\Routines\Services\RoutineSlugGenerator;
use App\Shared\Traits\HasName;
use App\Shared\Traits\HasSlug;
use App\Users\Enums\ProgressionStyle;
use App\Users\Enums\ProgressiveMidBlock;
use App\Users\Models\User;
use App\Workouts\Models\Workout;
use Database\Factories\RoutineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Override;

#[Fillable([
    'user_id',
    'name',
    'slug',
    'deload_every_n',
    'progression_style',
    'progressive_mid_block',
    'default_exercise_profile_id',
])]
#[UseFactory(RoutineFactory::class)]
#[RouteKey('slug')]
class Routine extends Model
{
    /** @var list<string> */
    public const array EDITOR_STRUCTURE = [
        'blocks.blockExercises.exercise',
        'blocks.setGroups.warmUpSteps',
        'blocks.setGroups.dropsetSegments',
    ];

    /** @var list<string> */
    public const array EDITOR_STRUCTURE_WITH_DELOAD = [
        'blocks.blockExercises.exercise',
        'blocks.blockExercises.deloadExercise',
        'blocks.setGroups.warmUpSteps',
        'blocks.setGroups.dropsetSegments',
    ];

    /** @var list<string> */
    public const array SNAPSHOT_STRUCTURE = [
        'blocks.blockExercises.exercise',
        'blocks.blockExercises.deloadExercise',
        'blocks.blockExercises.exerciseProfile',
        'blocks.setGroups.warmUpSteps',
        'blocks.setGroups.dropsetSegments',
    ];

    /** @use HasFactory<RoutineFactory> */
    use HasFactory;

    use HasName;
    use HasSlug;
    use SoftDeletes;

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (Routine $routine): void {
            if ($routine->slug !== null && $routine->slug !== '') {
                return;
            }

            $user = $routine->user ?? User::query()->find($routine->user_id);
            if ($user === null) {
                return;
            }

            $routine->slug = RoutineSlugGenerator::forUser($user, (string) $routine->name);
        });
    }

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'deload_every_n' => 'integer',
            'progression_style' => ProgressionStyle::class,
            'progressive_mid_block' => ProgressiveMidBlock::class,
            'default_exercise_profile_id' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<ExerciseProfile, $this> */
    public function defaultExerciseProfile(): BelongsTo
    {
        return $this->belongsTo(ExerciseProfile::class, 'default_exercise_profile_id');
    }

    /** @return HasMany<RoutineBlock, $this> */
    public function blocks(): HasMany
    {
        return $this->hasMany(RoutineBlock::class)->orderBy('position');
    }

    /** @return HasMany<Workout, $this> */
    public function workouts(): HasMany
    {
        return $this->hasMany(Workout::class);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withEditorStructure(Builder $query, bool $includeDeload = false): void
    {
        $query->with($includeDeload ? self::EDITOR_STRUCTURE_WITH_DELOAD : self::EDITOR_STRUCTURE);
    }
}
