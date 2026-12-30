<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ClassSessionStatus;
use App\Enums\EnrollmentStatus;
use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lugar de una persona en una sesión: con cupo o en la lista de espera.
 *
 * @property EnrollmentStatus $status
 * @property-read ClassSession $session
 * @property-read User $user
 */
#[Fillable(['class_session_id', 'user_id', 'status', 'waitlist_order'])]
class Enrollment extends Model
{
    use BelongsToGym, HasUuids, RecordsActivity;

    /** @return BelongsTo<ClassSession, $this> */
    public function session(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function activityLabel(): string
    {
        return $this->user()->value('name').' · '.$this->session()->firstOrFail()->activityLabel();
    }

    /** @param Builder<Enrollment> $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereIn('status', [EnrollmentStatus::Confirmed, EnrollmentStatus::Waitlisted]);
    }

    /**
     * Las que cuentan para el límite semanal: con cupo, o en espera de una clase que no ha empezado.
     *
     * @param  Builder<Enrollment>  $query
     */
    public function scopeUsingSpot(Builder $query): void
    {
        $query->whereHas('session', fn (Builder $session) => $session->where('status', ClassSessionStatus::Scheduled))
            ->where(fn (Builder $either) => $either
                ->where('status', EnrollmentStatus::Confirmed)
                ->orWhere(fn (Builder $waiting) => $waiting
                    ->where('status', EnrollmentStatus::Waitlisted)
                    ->whereHas('session', fn (Builder $session) => $session->where('starts_at', '>', now()))));
    }

    /**
     * Agrega el dato que usa waitlistPosition().
     *
     * @param  Builder<Enrollment>  $query
     */
    public function scopeWithWaitlistPosition(Builder $query): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select('enrollments.*');
        }

        $query->selectRaw(
            '(select count(*) from enrollments as ahead where ahead.class_session_id = enrollments.class_session_id'
            .' and ahead.status = ? and ahead.waitlist_order <= enrollments.waitlist_order) as waitlist_ahead',
            [EnrollmentStatus::Waitlisted->value],
        );
    }

    /** 1 para quien recibe el próximo cupo; vacío para quien no espera. Requiere withWaitlistPosition(). */
    public function waitlistPosition(): ?int
    {
        return $this->status === EnrollmentStatus::Waitlisted ? (int) $this->getAttribute('waitlist_ahead') : null;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'waitlist_order' => 'integer',
        ];
    }
}
