<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\Difficulty;
use App\Enums\DurationUnit;
use App\Enums\EnrollmentStatus;
use App\Enums\GymRole;
use App\Enums\SpaceType;
use App\Models\Concerns\BelongsToGym;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Quién hizo qué y cuándo. Solo se agregan registros: no se editan ni se borran.
 *
 * @property array<string, array{old: mixed, new: mixed}>|null $changed_values
 * @property-read User|null $user
 */
#[Fillable(['gym_id', 'user_id', 'event', 'subject_type', 'subject_id', 'subject_label', 'changed_values'])]
class Activity extends Model
{
    use BelongsToGym, HasUuids;

    public const UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Qué se hizo, en una palabra. */
    public function summary(): string
    {
        $changes = $this->changed_values ?? [];

        return match (true) {
            $this->subject_type === 'MembershipFreeze' => 'Congeló',
            $this->event === 'created' => 'Creó',
            ($changes['status']['new'] ?? null) === BookingStatus::Cancelled->value => 'Canceló',
            isset($changes['cancelled_at']) => 'Anuló',
            isset($changes['starts_on']) => 'Movió',
            isset($changes['ends_on']) => $changes['ends_on']['new'] > $changes['ends_on']['old'] ? 'Extendió' : 'Acortó',
            isset($changes['is_active']) => $changes['is_active']['new'] ? 'Reactivó' : 'Desactivó',
            isset($changes['suspended_at']) => $changes['suspended_at']['new'] === null ? 'Reactivó' : 'Suspendió',
            isset($changes['accepted_at']) => 'Aceptó',
            isset($changes['instructor_id']) => 'Cambió el instructor',
            ($changes['status']['old'] ?? null) === EnrollmentStatus::Waitlisted->value => 'Dio un cupo',
            // Reutiliza la inscripción que había cancelado.
            $this->subject_type === 'Enrollment' => 'Volvió a inscribir',
            default => 'Cambió',
        };
    }

    /** Valores anteriores y nuevos, para los cambios que la acción no explica por sí sola. */
    public function detail(): ?string
    {
        $labels = [
            'name' => 'nombre', 'description' => 'descripción', 'capacity' => 'capacidad',
            'type' => 'tipo', 'role' => 'rol', 'timezone' => 'zona horaria',
            'duration_minutes' => 'duración en minutos', 'difficulty' => 'dificultad',
            'price_cents' => 'precio', 'duration_count' => 'duración', 'duration_unit' => 'duración en', 'weekly_limit' => 'límite semanal',
            'starts_on' => 'inicio', 'ends_on' => 'vencimiento',
        ];

        $format = fn (string $key, mixed $value): string => match ($key) {
            'role' => GymRole::from($value)->getLabel(),
            'type' => SpaceType::from((int) $value)->getLabel(),
            'difficulty' => Difficulty::from($value)->getLabel(),
            'price_cents' => Money::format((int) $value),
            'duration_unit' => mb_strtolower(DurationUnit::from($value)->getLabel()),
            'weekly_limit' => $value === null ? 'sin límite' : (string) $value,
            'starts_on', 'ends_on' => CarbonImmutable::parse($value)->format('d/m/Y'),
            default => (string) $value,
        };

        return collect($this->changed_values)
            ->only(array_keys($labels))
            ->map(fn (array $change, string $key): string => "{$labels[$key]}: {$format($key, $change['old'])} → {$format($key, $change['new'])}")
            ->implode(', ') ?: null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'changed_values' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
