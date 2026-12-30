<?php

use App\Enums\BookingStatus;
use App\Enums\GymRole;
use App\Enums\SpaceType;
use App\Filament\Gym\Resources\Activities\ManageActivities;
use App\Filament\Gym\Resources\Bookings\ManageBookings;
use App\Filament\Gym\Resources\Members\ManageMembers;
use App\Filament\Gym\Resources\Spaces\ManageSpaces;
use App\Models\Activity;
use App\Models\Booking;
use App\Models\Gym;
use App\Models\Space;
use App\Notifications\StaffInvitation;
use App\Support\CurrentGym;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(fn () => useGym());

it('recepción reserva por un socio, con la hora del gimnasio', function () {
    $reception = actingInPanel(GymRole::Reception);
    $member = joinGym();
    $space = Space::factory()->create();
    $day = now('America/Lima')->addDays(2)->format('Y-m-d');

    Livewire::test(ManageBookings::class)
        ->callAction('create', ['user_id' => $member->user_id, 'starts_at' => "{$day} 20:00", 'minutes' => 90, 'space_id' => $space->id, 'notes' => 'Trae su mat'])
        ->assertHasNoFormErrors()
        ->assertNotified('Reserva creada');

    $booking = Booking::sole();
    expect($booking->user_id)->toBe($member->user_id)
        ->and($booking->starts_at->equalTo(now()->parse("{$day} 20:00", 'America/Lima')))->toBeTrue()
        ->and($booking->starts_at->diffInMinutes($booking->ends_at))->toEqual(90)
        ->and($booking->notes)->toBe('Trae su mat')
        ->and(Activity::where('subject_type', 'Booking')->sole()->user_id)->toBe($reception->user_id);
});

it('rechaza una reserva inválida', function (Closure $change, string $field) {
    actingInPanel(GymRole::Reception);
    $data = [
        'user_id' => joinGym()->user_id, 'space_id' => Space::factory()->create()->id, 'minutes' => 60,
        'starts_at' => now('America/Lima')->addDays(2)->format('Y-m-d 10:00'),
    ];

    Livewire::test(ManageBookings::class)
        ->callAction('create', [...$data, ...$change($data)])
        ->assertHasFormErrors([$field]);

    expect(Booking::count())->toBe(0);
})->with([
    'en el pasado' => [fn () => ['starts_at' => now('America/Lima')->subHour()->format('Y-m-d H:i')], 'starts_at'],
    'duración alterada' => [fn () => ['minutes' => 5000], 'minutes'],
    'persona suspendida' => [function () {
        $member = joinGym();
        $member->update(['suspended_at' => now()]);

        return ['user_id' => $member->user_id];
    }, 'user_id'],
    'espacio inactivo' => [fn () => ['space_id' => Space::factory()->create(['is_active' => false])->id], 'space_id'],
    'persona de otro gimnasio' => [function () {
        $gym = app(CurrentGym::class);

        return ['user_id' => $gym->run(Gym::factory()->create(), fn () => joinGym()->user_id)];
    }, 'user_id'],
]);

it('rechaza un espacio ocupado y explica el motivo', function () {
    actingInPanel(GymRole::Reception);
    $member = joinGym();
    $space = Space::factory()->create();
    $startsAt = now('America/Lima')->addDays(2)->setTime(10, 0);
    Booking::factory()->for($space)->create(['user_id' => $member->user_id, 'starts_at' => $startsAt->copy()->utc(), 'ends_at' => $startsAt->copy()->addHour()->utc()]);

    Livewire::test(ManageBookings::class)
        ->callAction('create', ['user_id' => $member->user_id, 'starts_at' => $startsAt->format('Y-m-d H:i'), 'minutes' => 60, 'space_id' => $space->id])
        ->assertNotified('El espacio no está disponible en el período solicitado');

    expect(Booking::count())->toBe(1);
});

it('recepción cancela una reserva y no puede repetirlo', function () {
    actingInPanel(GymRole::Reception);
    $booking = Booking::factory()->for(Space::factory())->create(['user_id' => joinGym()->user_id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour()]);

    Livewire::test(ManageBookings::class)
        ->callAction(TestAction::make('cancel')->table($booking))
        ->assertNotified('Reserva cancelada')
        ->assertActionHidden(TestAction::make('cancel')->table($booking));

    expect($booking->refresh()->status)->toBe(BookingStatus::Cancelled);
});

it('recepción suspende socios, pero no cambia roles, no invita ni suspende personal', function () {
    actingInPanel(GymRole::Reception);
    [$member, $instructor] = [joinGym(), joinGym(GymRole::Instructor)];

    Livewire::test(ManageMembers::class)
        ->assertActionHidden('invite')
        ->assertActionHidden(TestAction::make('changeRole')->table($member))
        ->assertActionHidden(TestAction::make('suspend')->table($instructor))
        ->callAction(TestAction::make('suspend')->table($member))
        ->assertNotified('Acceso suspendido');

    expect($member->refresh()->isSuspended())->toBeTrue();

    Livewire::test(ManageMembers::class)->callAction(TestAction::make('reactivate')->table($member));

    expect($member->refresh()->isSuspended())->toBeFalse();
});

it('muestra las fechas en la zona horaria del gimnasio', function () {
    actingInPanel(GymRole::Reception);
    $member = joinGym();
    // Las 23:00 del 29 en Lima ya son el 30 en UTC.
    $member->forceFill(['created_at' => '2026-12-30 04:00:00'])->save();

    Livewire::test(ManageMembers::class)->assertTableColumnFormattedStateSet('created_at', '29/12/2026', $member);
});

it('administración cambia roles e invita personal', function () {
    Notification::fake();
    actingInPanel(GymRole::Admin);
    $member = joinGym();

    Livewire::test(ManageMembers::class)
        ->callAction(TestAction::make('changeRole')->table($member), ['role' => 'reception'])
        ->assertHasNoFormErrors()
        ->callAction('invite', ['email' => 'Ana@Correo.test', 'role' => 'instructor'])
        ->assertHasNoFormErrors()
        ->assertNotified('Invitación enviada');

    expect($member->refresh()->role)->toBe(GymRole::Reception);
    Notification::assertSentOnDemandTimes(StaffInvitation::class, 1);
    $this->assertDatabaseHas('invitations', ['email' => 'ana@correo.test', 'role' => 'instructor']);
});

it('no deja al gimnasio sin administrador y explica el motivo', function () {
    $admin = actingInPanel(GymRole::Admin);

    Livewire::test(ManageMembers::class)
        ->callAction(TestAction::make('suspend')->table($admin))
        ->assertNotified('El gimnasio debe tener al menos un administrador');

    expect($admin->refresh()->isSuspended())->toBeFalse();
});

it('recepción ve los espacios, pero no los cambia', function () {
    actingInPanel(GymRole::Reception);
    $space = Space::factory()->create();

    Livewire::test(ManageSpaces::class)
        ->assertCanSeeTableRecords([$space])
        ->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('edit')->table($space))
        ->assertActionHidden(TestAction::make('deactivate')->table($space));
});

it('administración crea, edita, desactiva y reactiva espacios', function () {
    actingInPanel(GymRole::Admin);

    Livewire::test(ManageSpaces::class)
        ->callAction('create', ['name' => 'Sala Yoga', 'type' => SpaceType::GymArea->value, 'capacity' => 10])
        ->assertHasNoFormErrors();
    $space = Space::sole();

    Livewire::test(ManageSpaces::class)
        ->callAction(TestAction::make('edit')->table($space), ['name' => 'Sala Zen', 'capacity' => 12])
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make('deactivate')->table($space));
    expect($space->refresh()->only(['name', 'capacity', 'is_active']))->toBe(['name' => 'Sala Zen', 'capacity' => 12, 'is_active' => false]);

    Livewire::test(ManageSpaces::class)
        ->filterTable('is_active', false)
        ->callAction(TestAction::make('reactivate')->table($space));
    expect($space->refresh()->is_active)->toBeTrue();
});

it('no admite dos espacios con el mismo nombre', function (string $action) {
    actingInPanel(GymRole::Admin);
    Space::factory()->create(['name' => 'Sala Yoga']);
    $other = Space::factory()->create(['name' => 'Otra']);

    Livewire::test(ManageSpaces::class)
        ->callAction(
            $action === 'create' ? 'create' : TestAction::make('edit')->table($other),
            ['name' => 'Sala Yoga', 'type' => SpaceType::GymArea->value, 'capacity' => 10],
        )
        ->assertNotified('Ya existe un espacio con ese nombre');

    expect(Space::where('name', 'Sala Yoga')->count())->toBe(1);
})->with(['create', 'edit']);

it('el registro cuenta qué cambió', function () {
    $admin = actingInPanel(GymRole::Admin);
    $member = joinGym();
    $member->update(['role' => GymRole::Reception]);
    $space = Space::factory()->create();
    $space->deactivate();

    Livewire::test(ManageActivities::class)
        ->assertSee($admin->user->name)
        ->assertSee('rol: Socio → Recepción')
        ->assertSee('Desactivó')
        ->assertSee('Creó');
});
