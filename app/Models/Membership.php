<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MembershipStatus;
use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Database\Factories\MembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Período pagado por una persona. Renovar crea otra, a continuación.
 *
 * Las fechas son días del gimnasio (AAAA-MM-DD), ambos inclusive.
 *
 * @property string $starts_on
 * @property string $ends_on
 * @property-read MembershipPlan $plan
 * @property-read User $user
 * @property-read Payment|null $payment
 * @property-read Collection<int, MembershipFreeze> $freezes
 */
#[Fillable(['user_id', 'membership_plan_id', 'starts_on', 'ends_on', 'weekly_limit', 'cancelled_at'])]
class Membership extends Model
{
    /** @use HasFactory<MembershipFactory> */
    use BelongsToGym, HasFactory, HasUuids, RecordsActivity;

    /** @var array<string, mixed> */
    protected $attributes = [
        'weekly_limit' => null,
        'cancelled_at' => null,
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<MembershipPlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(MembershipPlan::class, 'membership_plan_id');
    }

    /** @return HasMany<MembershipFreeze, $this> */
    public function freezes(): HasMany
    {
        return $this->hasMany(MembershipFreeze::class);
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function activityLabel(): string
    {
        return $this->user()->value('name').' · '.$this->plan()->value('name');
    }

    public function status(string $today): MembershipStatus
    {
        return match (true) {
            $this->cancelled_at !== null => MembershipStatus::Cancelled,
            $this->ends_on < $today => MembershipStatus::Expired,
            $this->starts_on > $today => MembershipStatus::Upcoming,
            ($freeze = $this->pendingFreeze($today)) !== null && $freeze->starts_on <= $today => MembershipStatus::Frozen,
            default => MembershipStatus::Active,
        };
    }

    /** El congelamiento en curso o programado. Hay uno como máximo. */
    public function pendingFreeze(string $today): ?MembershipFreeze
    {
        return $this->freezes->first(fn (MembershipFreeze $freeze): bool => $freeze->ends_on >= $today);
    }

    /** @param Builder<Membership> $query */
    public function scopeNotCancelled(Builder $query): void
    {
        $query->whereNull('cancelled_at');
    }

    /**
     * Las que permiten reservar para esa fecha.
     *
     * @param  Builder<Membership>  $query
     */
    public function scopeCovering(Builder $query, string $date): void
    {
        $query->whereNull('cancelled_at')
            ->where('starts_on', '<=', $date)
            ->where('ends_on', '>=', $date)
            ->whereDoesntHave('freezes', fn (Builder $freezes) => $freezes->where('starts_on', '<=', $date)->where('ends_on', '>=', $date));
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'weekly_limit' => 'integer',
            'cancelled_at' => 'immutable_datetime',
        ];
    }
}
