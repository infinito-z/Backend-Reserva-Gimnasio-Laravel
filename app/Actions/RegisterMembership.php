<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Support\CurrentGym;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Registra el pago de un plan. Sirve igual para la primera membresía y para renovar. */
class RegisterMembership
{
    public function __construct(
        private readonly CurrentGym $currentGym,
        private readonly LockActiveMember $lockActiveMember,
    ) {}

    /** @param  string|null  $startsOn  AAAA-MM-DD. Vacío: hoy, o al terminar lo que la persona ya pagó. */
    public function handle(string $userId, string $planId, PaymentMethod $method, ?string $operationNumber = null, ?string $startsOn = null): Membership
    {
        $operationNumber = $method->hasOperationNumber() ? Str::upper(trim((string) $operationNumber)) : null;

        if ($operationNumber === '') {
            throw new BusinessRuleException('Falta el número de operación');
        }

        try {
            return DB::transaction(function () use ($userId, $planId, $method, $operationNumber, $startsOn): Membership {
                $this->lockActiveMember->handle($userId);

                $plan = MembershipPlan::active()->find($planId) ?? throw new BusinessRuleException('El plan no está activo');
                $start = $this->startDate($userId, $startsOn);
                $end = $plan->lastDayFrom($start);

                $overlap = Membership::notCancelled()
                    ->where('user_id', $userId)
                    ->where('starts_on', '<=', $end->toDateString())
                    ->where('ends_on', '>=', $start->toDateString())
                    ->orderBy('starts_on')
                    ->first();

                if ($overlap !== null) {
                    throw new BusinessRuleException('Se cruza con otra membresía, del '.self::format($overlap->starts_on).' al '.self::format($overlap->ends_on));
                }

                $membership = Membership::create([
                    'user_id' => $userId,
                    'membership_plan_id' => $plan->id,
                    'starts_on' => $start->toDateString(),
                    'ends_on' => $end->toDateString(),
                    'weekly_limit' => $plan->weekly_limit,
                ]);

                Payment::create([
                    'membership_id' => $membership->id,
                    'amount_cents' => $plan->price_cents,
                    'method' => $method,
                    'operation_number' => $operationNumber,
                    'recorded_by' => Auth::id(),
                ]);

                return $membership;
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('Ya se registró un pago con ese número de operación');
        }
    }

    private function startDate(string $userId, ?string $startsOn): CarbonImmutable
    {
        $today = $this->currentGym->today();

        if ($startsOn !== null) {
            return $startsOn >= $today
                ? CarbonImmutable::parse($startsOn)
                : throw new BusinessRuleException('La membresía no puede empezar en el pasado');
        }

        $lastDay = Membership::notCancelled()->where('user_id', $userId)->max('ends_on');

        return $lastDay !== null && $lastDay >= $today
            ? CarbonImmutable::parse($lastDay)->addDay()
            : CarbonImmutable::parse($today);
    }

    private static function format(string $date): string
    {
        return CarbonImmutable::parse($date)->format('d/m/Y');
    }
}
