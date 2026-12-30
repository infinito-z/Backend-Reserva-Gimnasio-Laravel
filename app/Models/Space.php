<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SpaceType;
use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Database\Factories\SpaceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property SpaceType $type
 */
#[Fillable(['name', 'description', 'capacity', 'type'])]
class Space extends Model
{
    /** @use HasFactory<SpaceFactory> */
    use BelongsToGym, HasFactory, HasUuids, RecordsActivity;

    /** @var array<string, mixed> */
    protected $attributes = [
        'description' => '',
        'is_active' => true,
    ];

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<ClassSchedule, $this> */
    public function classSchedules(): HasMany
    {
        return $this->hasMany(ClassSchedule::class);
    }

    /** @return HasMany<ClassSession, $this> */
    public function classSessions(): HasMany
    {
        return $this->hasMany(ClassSession::class);
    }

    public function activityLabel(): string
    {
        return $this->name;
    }

    /** @param Builder<Space> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function deactivate(): void
    {
        $this->is_active = false;
        $this->save();
    }

    public function reactivate(): void
    {
        $this->is_active = true;
        $this->save();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'type' => SpaceType::class,
            'is_active' => 'boolean',
        ];
    }
}
