<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Difficulty;
use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Database\Factories\ClassTypeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Qué se enseña: "Yoga", "Spinning". Cuándo y dónde lo dice cada ClassSchedule.
 *
 * @property Difficulty $difficulty
 */
#[Fillable(['name', 'description', 'duration_minutes', 'difficulty', 'is_active'])]
class ClassType extends Model
{
    /** @use HasFactory<ClassTypeFactory> */
    use BelongsToGym, HasFactory, HasUuids, RecordsActivity;

    /** @var array<string, mixed> */
    protected $attributes = [
        'description' => '',
        'is_active' => true,
    ];

    /** @return HasMany<ClassSchedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    public function activityLabel(): string
    {
        return $this->name;
    }

    /** @param Builder<ClassType> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'difficulty' => Difficulty::class,
            'is_active' => 'boolean',
        ];
    }
}
