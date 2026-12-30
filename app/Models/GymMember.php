<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GymRole;
use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Database\Factories\GymMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pertenencia de una persona a un gimnasio, con su rol en él.
 *
 * @property GymRole $role
 * @property-read Gym $gym
 * @property-read User $user
 */
#[Fillable(['user_id', 'role', 'suspended_at'])]
class GymMember extends Model
{
    /** @use HasFactory<GymMemberFactory> */
    use BelongsToGym, HasFactory, HasUuids, RecordsActivity;

    /** @var array<string, mixed> */
    protected $attributes = [
        'suspended_at' => null,
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Membership, $this> */
    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class, 'user_id', 'user_id');
    }

    public function activityLabel(): string
    {
        return (string) $this->user()->value('name');
    }

    /** @param Builder<GymMember> $query */
    public function scopeStaff(Builder $query): void
    {
        $query->where('role', '!=', GymRole::Member);
    }

    /** @param Builder<GymMember> $query */
    public function scopeActive(Builder $query): void
    {
        $query->whereNull('suspended_at');
    }

    /**
     * Quienes pueden reservar para esa fecha: el personal y los socios con membresía.
     *
     * @param  Builder<GymMember>  $query
     */
    public function scopeAllowedOn(Builder $query, string $date): void
    {
        $query->where(fn (Builder $either) => $either
            ->where('role', '!=', GymRole::Member)
            ->orWhereIn('user_id', Membership::covering($date)->select('user_id')));
    }

    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => GymRole::class,
            'suspended_at' => 'immutable_datetime',
        ];
    }
}
