<?php

use App\Enums\DurationUnit;
use App\Enums\GymRole;
use App\Enums\PaymentMethod;
use App\Filament\Gym\Resources\Members\ManageMembers;
use App\Filament\Gym\Resources\MembershipPlans\ManageMembershipPlans;
use App\Filament\Gym\Resources\Memberships\ManageMemberships;
use App\Models\GymMember;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Payment;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2027-03-01 12:00:00');
    useGym();
    $this->member = GymMember::factory()->create();
});

it('administración crea, edita, desactiva y reactiva un plan', function () {
    actingInPanel(GymRole::Admin);

    Livewire::test(ManageMembershipPlans::class)
        ->callAction('create', ['name' => 'Mensual', 'price' => '99.90', 'duration_count' => 1, 'duration_unit' => 'MONTH', 'weekly_limit' => 3])
        ->assertHasNoFormErrors();
    $plan = MembershipPlan::sole();
    expect($plan->only(['price_cents', 'duration_unit', 'weekly_limit']))->toBe(['price_cents' => 9990, 'duration_unit' => DurationUnit::Month, 'weekly_limit' => 3]);

    Livewire::test(ManageMembershipPlans::class)
        ->mountAction(TestAction::make('edit')->table($plan))
        ->assertSchemaStateSet(['price' => '99.90'])
        ->fillForm(['price' => '120', 'weekly_limit' => null])
        ->callMountedAction()
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make('deactivate')->table($plan));
    expect($plan->refresh()->only(['price_cents', 'weekly_limit', 'is_active']))->toBe(['price_cents' => 12000, 'weekly_limit' => null, 'is_active' => false]);

    Livewire::test(ManageMembershipPlans::class)->filterTable('is_active', false)->callAction(TestAction::make('reactivate')->table($plan));
    expect($plan->refresh()->is_active)->toBeTrue();
});

it('rechaza precios que no se entienden y nombres repetidos', function () {
    actingInPanel(GymRole::Admin);
    MembershipPlan::factory()->create(['name' => 'Mensual']);

    foreach (['0', '-5', 'gratis', '1,234.50'] as $price) {
        Livewire::test(ManageMembershipPlans::class)->callAction('create', ['name' => 'Otro', 'price' => $price])->assertHasFormErrors(['price']);
    }

    Livewire::test(ManageMembershipPlans::class)->callAction('create', ['name' => 'Mensual', 'price' => '100'])->assertNotified('Ya existe un plan con ese nombre');
    expect(MembershipPlan::count())->toBe(1);
});

it('recepción registra un pago desde membresías y desde personas, y renueva', function () {
    $reception = actingInPanel(GymRole::Reception);
    $plan = MembershipPlan::factory()->create();
    $form = ['membership_plan_id' => $plan->id, 'method' => 'YAPE'];

    Livewire::test(ManageMemberships::class)
        ->callAction('registerMembership', [...$form, 'user_id' => $this->member->user_id])
        ->assertHasFormErrors(['operation_number' => 'required']);
    Livewire::test(ManageMemberships::class)
        ->callAction('registerMembership', [...$form, 'user_id' => $this->member->user_id, 'operation_number' => '001'])
        ->assertHasNoFormErrors()
        ->assertNotified('Pago registrado');
    Livewire::test(ManageMembers::class)
        ->assertTableColumnStateSet('membership', 'Hasta el 31/03/2027', $this->member)
        ->callAction(TestAction::make('registerMembership')->table($this->member), ['membership_plan_id' => $plan->id])
        ->assertHasNoFormErrors();
    Livewire::test(ManageMemberships::class)
        ->callAction(TestAction::make('renew')->table(Membership::orderBy('starts_on')->first()))
        ->assertHasNoFormErrors();

    expect(Membership::orderBy('starts_on')->pluck('starts_on')->all())->toBe(['2027-03-01', '2027-04-01', '2027-05-01'])
        ->and(Payment::pluck('recorded_by')->unique()->all())->toBe([$reception->user_id])
        ->and(Payment::where('method', PaymentMethod::Cash)->count())->toBe(2);
});

it('no repite un número de operación', function () {
    actingInPanel(GymRole::Reception);
    $data = ['user_id' => $this->member->user_id, 'membership_plan_id' => MembershipPlan::factory()->create()->id, 'method' => 'PLIN', 'operation_number' => '9'];

    Livewire::test(ManageMemberships::class)->callAction('registerMembership', $data)->assertHasNoFormErrors();
    Livewire::test(ManageMemberships::class)->callAction('registerMembership', $data)->assertNotified('Ya se registró un pago con ese número de operación');

    expect(Membership::count())->toBe(1);
});

it('recepción congela y reanuda, pero solo administración anula', function () {
    $membership = Membership::factory()->create(['user_id' => $this->member->user_id, 'starts_on' => '2027-03-01', 'ends_on' => '2027-03-31']);
    Payment::create(['membership_id' => $membership->id, 'amount_cents' => 100, 'method' => PaymentMethod::Cash]);
    actingInPanel(GymRole::Reception);

    Livewire::test(ManageMemberships::class)
        ->callAction(TestAction::make('freeze')->table($membership), ['starts_on' => '2027-03-02', 'ends_on' => '2027-03-04'])
        ->assertHasNoFormErrors();
    expect($membership->refresh()->ends_on)->toBe('2027-04-03');

    Livewire::test(ManageMemberships::class)
        ->assertActionHidden(TestAction::make('cancel')->table($membership))
        ->callAction(TestAction::make('resume')->table($membership));
    expect($membership->refresh()->ends_on)->toBe('2027-03-31');

    actingInPanel(GymRole::Admin);
    Livewire::test(ManageMemberships::class)->callAction(TestAction::make('cancel')->table($membership));
    expect($membership->refresh()->cancelled_at)->not->toBeNull();
});

it('recepción ve los planes sin poder cambiarlos', function () {
    actingInPanel(GymRole::Reception);
    $plan = MembershipPlan::factory()->create();

    Livewire::test(ManageMembershipPlans::class)
        ->assertCanSeeTableRecords([$plan])
        ->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('edit')->table($plan))
        ->assertActionHidden(TestAction::make('deactivate')->table($plan));
});

it('filtra las que vencen pronto y oculta las vencidas', function () {
    actingInPanel(GymRole::Reception);
    $ending = fn (string $date) => Membership::factory()->create(['ends_on' => $date]);
    [$expired, $soon, $later] = [$ending('2027-02-28'), $ending('2027-03-08'), $ending('2027-03-09')];

    Livewire::test(ManageMemberships::class)
        ->assertCanSeeTableRecords([$soon, $later])
        ->assertCanNotSeeTableRecords([$expired])
        ->filterTable('expiring')
        ->assertCanSeeTableRecords([$soon])
        ->assertCanNotSeeTableRecords([$later]);
});
