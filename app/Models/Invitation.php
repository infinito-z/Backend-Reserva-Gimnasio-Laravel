<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GymRole;
use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Invitación para trabajar en un gimnasio. Sirve una vez y vence.
 *
 * @property GymRole $role
 * @property-read Gym $gym
 */
#[Fillable(['email', 'role', 'token_hash', 'expires_at', 'accepted_at'])]
#[Hidden(['token_hash'])]
class Invitation extends Model
{
    use BelongsToGym, HasUuids, RecordsActivity;

    public function activityLabel(): string
    {
        return $this->email;
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** @param Builder<Invitation> $query */
    public function scopePending(Builder $query): void
    {
        $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    /**
     * Busca en todos los gimnasios: el enlace no indica de cuál es.
     *
     * @return Builder<Invitation>
     */
    public static function forToken(string $token): Builder
    {
        return static::withoutGlobalScope('gym')
            ->pending()
            ->where('token_hash', self::hashToken($token))
            ->whereRelation('gym', 'is_active', true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'role' => GymRole::class,
            'expires_at' => 'immutable_datetime',
            'accepted_at' => 'immutable_datetime',
        ];
    }
}
