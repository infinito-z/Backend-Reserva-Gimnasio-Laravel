<?php

use App\Filament\Platform\Resources\Gyms\ManageGyms;
use App\Models\Activity;
use App\Models\Gym;
use App\Models\User;
use App\Notifications\StaffInvitation;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->create()->forceFill(['is_platform_admin' => true]);
    $this->owner->save();
    $this->actingAs($this->owner, 'web');
    Filament::setCurrentPanel('platform');
});

it('crea un gimnasio e invita a su administrador', function () {
    Notification::fake();

    Livewire::test(ManageGyms::class)
        ->callAction('create', ['name' => 'Gimnasio Sur', 'slug' => 'gimnasio-sur', 'timezone' => 'America/Lima'])
        ->assertHasNoFormErrors();
    $gym = Gym::sole();

    Livewire::test(ManageGyms::class)
        ->callAction(TestAction::make('invite')->table($gym), ['email' => 'ana@correo.test', 'role' => 'admin'])
        ->assertHasNoFormErrors()
        ->assertNotified('Invitación enviada');

    $this->assertDatabaseHas('invitations', ['gym_id' => $gym->id, 'email' => 'ana@correo.test', 'role' => 'admin']);
    Notification::assertSentOnDemandTimes(StaffInvitation::class, 1);
    expect(Activity::withoutGlobalScope('gym')->where('gym_id', $gym->id)->pluck('user_id')->unique()->all())->toBe([$this->owner->id]);
});

it('rechaza un identificador inválido o repetido', function (string $slug) {
    Gym::factory()->create(['slug' => 'central']);

    Livewire::test(ManageGyms::class)
        ->callAction('create', ['name' => 'Otro', 'slug' => $slug, 'timezone' => 'America/Lima'])
        ->assertHasFormErrors(['slug']);
})->with(['central', 'Con Espacios', '-guion']);

it('cambia el nombre, pero nunca el identificador', function () {
    $gym = Gym::factory()->create(['slug' => 'central']);

    Livewire::test(ManageGyms::class)
        ->callAction(TestAction::make('edit')->table($gym), ['name' => 'Nombre nuevo', 'slug' => 'otro'])
        ->assertHasNoFormErrors();

    expect($gym->refresh()->only(['name', 'slug']))->toBe(['name' => 'Nombre nuevo', 'slug' => 'central']);
});

it('suspender un gimnasio lo cierra también en la API', function () {
    $gym = Gym::factory()->create(['slug' => 'central']);

    Livewire::test(ManageGyms::class)->callAction(TestAction::make('suspend')->table($gym));
    $this->getJson('/api/gyms/central')->assertNotFound();

    Livewire::test(ManageGyms::class)->callAction(TestAction::make('reactivate')->table($gym));
    $this->getJson('/api/gyms/central')->assertOk();
});

it('muestra cuántas personas tiene cada gimnasio', function () {
    useGym();
    joinGym();
    joinGym();

    Livewire::test(ManageGyms::class)->assertTableColumnStateSet('members_count', 2, Gym::sole());
});
