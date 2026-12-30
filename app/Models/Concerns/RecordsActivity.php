<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Activity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Registra quién crea o cambia el modelo, venga de la API, de un panel o de un comando.
 *
 * Usa los eventos de Eloquent: un cambio masivo con el query builder no queda registrado.
 *
 * @phpstan-require-extends Model
 */
trait RecordsActivity
{
    /** Texto para reconocer el registro sin tener que abrirlo. */
    abstract public function activityLabel(): string;

    public static function bootRecordsActivity(): void
    {
        static::created(function (self $model): void {
            if ($model->recordsCreation()) {
                $model->recordActivity('created');
            }
        });

        static::updated(function (self $model): void {
            $changes = Arr::map(
                Arr::except($model->getChanges(), ['updated_at', ...$model->getHidden()]),
                fn (mixed $new, string $key): array => ['old' => $model->getRawOriginal($key), 'new' => $new],
            );

            if ($changes !== []) {
                $model->recordActivity('updated', $changes);
            }
        });
    }

    protected function recordsCreation(): bool
    {
        return true;
    }

    /** @param array<string, array{old: mixed, new: mixed}>|null $changes */
    private function recordActivity(string $event, ?array $changes = null): void
    {
        Activity::create([
            'gym_id' => $this->getAttributes()['gym_id'] ?? $this->getKey(),
            'user_id' => Auth::id(),
            'event' => $event,
            'subject_type' => class_basename($this),
            'subject_id' => $this->getKey(),
            'subject_label' => Str::limit($this->activityLabel(), 250),
            'changed_values' => $changes,
        ]);
    }
}
