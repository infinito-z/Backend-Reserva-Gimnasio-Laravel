<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DurationUnit;
use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Carbon\CarbonImmutable;
use Database\Factories\MembershipPlanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Lo que vende un gimnasio: "Mensual", "Trimestral".
 *
 * @property DurationUnit $duration_unit
 */
#[Fillable(['name', 'price_cents', 'duration_count', 'duration_unit', 'weekly_limit', 'is_active'])]
class MembershipPlan extends Model
{
    /** @use HasFactory<MembershipPlanFactory> */
    use BelongsToGym, HasFactory, HasUuids, RecordsActivity;

    /** @var array<string, mixed> */
    protected $attributes = [
        'weekly_limit' => null,
        'is_active' => true,
    ];

    public function activityLabel(): string
    {
        return $this->name;
    }

    public function durationLabel(): string
    {
        return $this->duration_unit->describe($this->duration_count);
    }

    /** Último día que cubre si empieza en esa fecha. Un mes desde el 30/12 termina el 29/01. */
    public function lastDayFrom(CarbonImmutable $startsOn): CarbonImmutable
    {
        return match ($this->duration_unit) {
            DurationUnit::Day => $startsOn->addDays($this->duration_count - 1),
            DurationUnit::Month => $startsOn->addMonthsNoOverflow($this->duration_count)->subDay(),
        };
    }

    /** @param Builder<MembershipPlan> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'duration_count' => 'integer',
            'duration_unit' => DurationUnit::class,
            'weekly_limit' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
