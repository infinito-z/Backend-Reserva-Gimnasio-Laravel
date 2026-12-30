<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BookingStatus;
use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property BookingStatus $status
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 */
#[Fillable(['space_id', 'user_id', 'starts_at', 'ends_at', 'status', 'notes'])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use BelongsToGym, HasFactory, HasUuids, RecordsActivity;

    /** @return BelongsTo<Space, $this> */
    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activityLabel(): string
    {
        return implode(' · ', [
            $this->user()->value('name'),
            $this->space()->value('name'),
            $this->starts_at->setTimezone((string) $this->gym()->value('timezone'))->format('d/m/Y H:i'),
        ]);
    }

    /**
     * Reservas vigentes que se cruzan con el período. Dos reservas seguidas no se cruzan.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeOccupying(Builder $query, CarbonInterface $startsAt, CarbonInterface $endsAt): void
    {
        $query->whereIn('status', BookingStatus::occupying())
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'status' => BookingStatus::class,
        ];
    }
}
