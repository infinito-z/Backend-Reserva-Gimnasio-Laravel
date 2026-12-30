<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GymRole;
use App\Notifications\ResetPassword;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;
use Laravel\Sanctum\HasApiTokens;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasTenants
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUuids, Notifiable;

    /**
     * Gimnasios a los que pertenece. Es de la persona, no del gimnasio actual: por eso no filtra por él.
     *
     * @return HasMany<GymMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(GymMember::class)->withoutGlobalScope('gym');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'gym' => $this->managedGyms()->exists(),
            'platform' => $this->is_platform_admin,
            default => false,
        };
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $this->managedGyms()->whereKey($tenant->getKey())->exists();
    }

    /** @return Collection<int, Gym> */
    public function getTenants(Panel $panel): Collection
    {
        return $this->managedGyms()->orderBy('name')->get();
    }

    /**
     * Gimnasios cuyo panel puede abrir: activos y donde es recepción o administración.
     *
     * @return Builder<Gym>
     */
    private function managedGyms(): Builder
    {
        return Gym::active()->whereIn('id', $this->memberships()
            ->active()
            ->whereIn('role', array_filter(GymRole::cases(), fn (GymRole $role): bool => $role->isFrontDesk()))
            ->select('gym_id'));
    }

    /** @param string $token */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPassword($token));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platform_admin' => 'boolean',
        ];
    }
}
