<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\DurationUnit;
use App\Enums\PaymentMethod;
use App\Models\Gym;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use App\Models\User;
use App\Support\CurrentGym;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/** Planes de ejemplo. Solo para desarrollo: Sara tiene su membresía al día y la de Saúl acaba de vencer. */
class MembershipSeeder extends Seeder
{
    /** Nombre, céntimos, duración y límite por semana. */
    private const PLANS = [
        'gimnasio-central' => [
            ['Mensual 3 veces por semana', 9900, 1, 3],
            ['Mensual libre', 14900, 1, null],
            ['Trimestral libre', 39900, 3, null],
        ],
        'gimnasio-norte' => [['Mensual', 8000, 1, null]],
    ];

    public function run(CurrentGym $currentGym): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        foreach (self::PLANS as $slug => $plans) {
            $currentGym->run(Gym::where('slug', $slug)->sole(), function () use ($currentGym, $slug, $plans): void {
                foreach ($plans as [$name, $price, $months, $limit]) {
                    MembershipPlan::firstOrCreate(['name' => $name], [
                        'price_cents' => $price, 'duration_count' => $months, 'duration_unit' => DurationUnit::Month, 'weekly_limit' => $limit,
                    ]);
                }

                if ($slug === 'gimnasio-central' && Membership::doesntExist()) {
                    $today = CarbonImmutable::parse($currentGym->today());
                    $this->sell('socia@central.test', $today->subDays(5));
                    $this->sell('socio@central.test', $today->subMonthsNoOverflow(1)->subDay());
                }
            });
        }
    }

    private function sell(string $email, CarbonImmutable $startsOn): void
    {
        $plan = MembershipPlan::where('name', 'Mensual 3 veces por semana')->sole();
        $membership = Membership::create([
            'user_id' => User::where('email', $email)->sole()->id,
            'membership_plan_id' => $plan->id,
            'starts_on' => $startsOn->toDateString(),
            'ends_on' => $plan->lastDayFrom($startsOn)->toDateString(),
            'weekly_limit' => $plan->weekly_limit,
        ]);

        Payment::create(['membership_id' => $membership->id, 'amount_cents' => $plan->price_cents, 'method' => PaymentMethod::Cash]);
    }
}
