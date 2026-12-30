<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Database\Factories\GymFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cliente de la plataforma. Sus datos nunca se mezclan con los de otro gimnasio.
 */
#[Fillable(['name', 'slug', 'timezone'])]
class Gym extends Model
{
    /** @use HasFactory<GymFactory> */
    use HasFactory, HasUuids, RecordsActivity;

    /** Formato del identificador que aparece en la URL. */
    public const SLUG_PATTERN = '[a-z0-9]+(?:-[a-z0-9]+)*';

    /** @var array<string, mixed> */
    protected $attributes = [
        'timezone' => 'America/Lima',
        'is_active' => true,
    ];

    /**
     * No depende del gimnasio actual: sirve para consultarlo desde la plataforma.
     *
     * @return HasMany<GymMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(GymMember::class)->withoutGlobalScope('gym');
    }

    public function activityLabel(): string
    {
        return $this->name;
    }

    /** @param Builder<Gym> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
