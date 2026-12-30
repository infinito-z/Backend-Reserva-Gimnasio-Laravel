<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Gym;
use App\Support\CurrentGym;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Para todo modelo cuyos datos son de un gimnasio.
 *
 * Las consultas se limitan al gimnasio actual y los registros nuevos se crean en él.
 * Sin gimnasio actual, ambas operaciones fallan.
 *
 * @phpstan-require-extends Model
 */
trait BelongsToGym
{
    public static function bootBelongsToGym(): void
    {
        static::addGlobalScope('gym', function (Builder $query): void {
            $query->where($query->qualifyColumn('gym_id'), app(CurrentGym::class)->id());
        });

        static::creating(function (Model $model): void {
            if ($model->getAttributes()['gym_id'] ?? null) {
                return;
            }

            $model->setAttribute('gym_id', app(CurrentGym::class)->id());
        });
    }

    /** @return BelongsTo<Gym, $this> */
    public function gym(): BelongsTo
    {
        return $this->belongsTo(Gym::class);
    }
}
