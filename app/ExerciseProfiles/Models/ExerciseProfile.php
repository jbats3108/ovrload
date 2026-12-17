<?php

namespace App\ExerciseProfiles\Models;

use App\ExerciseProfiles\Enums\ExerciseProfileKind;
use App\ExerciseProfiles\Enums\ExerciseProfileStatus;
use App\ExerciseProfiles\Services\ExerciseProfileRecipe;
use App\Shared\Support\WarmUpStepSupport;
use App\Users\Models\User;
use Database\Factories\ExerciseProfiles\Models\ExerciseProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

#[Fillable([
    'user_id',
    'created_by_user_id',
    'kind',
    'status',
    'name',
    'slug',
    'slug_scope',
    'target_reps',
    'floor_override',
    'working_rest_seconds',
    'warm_up_steps',
    'deload_weight_factor',
    'deload_reps_factor',
    'recipe_fingerprint',
    'published_at',
])]
#[UseFactory(ExerciseProfileFactory::class)]
class ExerciseProfile extends Model
{
    /** @use HasFactory<ExerciseProfileFactory> */
    use HasFactory;

    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = [
        'deload_weight_factor' => 0.5,
        'deload_reps_factor' => 0.5,
    ];

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'kind' => ExerciseProfileKind::class,
            'status' => ExerciseProfileStatus::class,
            'target_reps' => 'integer',
            'floor_override' => 'integer',
            'working_rest_seconds' => 'integer',
            'warm_up_steps' => 'array',
            'deload_weight_factor' => 'decimal:3',
            'deload_reps_factor' => 'decimal:3',
            'published_at' => 'datetime',
        ];
    }

    /** @return HasMany<User, $this> */
    public function defaultedByUsers(): HasMany
    {
        return $this->hasMany(User::class, 'default_exercise_profile_id');
    }

    public function isPreset(): bool
    {
        return $this->kind === ExerciseProfileKind::Preset;
    }

    public function isCustom(): bool
    {
        return $this->kind === ExerciseProfileKind::Custom;
    }

    public function isPublished(): bool
    {
        return $this->status === ExerciseProfileStatus::Published;
    }

    public function isArchived(): bool
    {
        return $this->status === ExerciseProfileStatus::Archived;
    }

    public function isSelectable(): bool
    {
        return $this->isPublished();
    }

    public function displayName(): string
    {
        return $this->isPreset() ? 'OVRLOAD '.$this->name : $this->name;
    }

    public function recipe(): ExerciseProfileRecipe
    {
        return new ExerciseProfileRecipe(
            targetReps: $this->target_reps,
            floorOverride: $this->floor_override,
            workingRestSeconds: $this->working_rest_seconds,
            warmUpSteps: $this->warmUpStepList(),
        );
    }

    /**
     * @return list<array{mode: string, percent?: int, reps: int}>
     */
    public function warmUpStepList(): array
    {
        $steps = is_array($this->warm_up_steps) ? $this->warm_up_steps : [];

        return array_map(
            WarmUpStepSupport::toStorage(...),
            WarmUpStepSupport::normalizeList(array_values($steps)),
        )
            |> array_values(...);
    }

    public function resolvedFloor(): int
    {
        return $this->recipe()->resolvedFloor();
    }
}
