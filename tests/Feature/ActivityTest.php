<?php

use App\Enums\GymRole;
use App\Models\Activity;
use App\Models\Gym;
use App\Models\Invitation;
use App\Models\Space;
use Illuminate\Support\Facades\Notification;

/** @return array<string, mixed> */
function lastActivity(string $subject): array
{
    return Activity::where('subject_type', $subject)->get()->last()->only(['user_id', 'event', 'subject_label', 'changed_values']);
}

it('registra quién reserva y quién cancela, aunque sea por otra persona', function () {
    useGym();
    $space = Space::factory()->create(['name' => 'Sala Yoga']);
    $member = joinGym();
    $reception = actingInGym(GymRole::Reception);
    $startsAt = now()->addDay()->setTime(15, 0);
    $label = "{$member->user->name} · Sala Yoga · {$startsAt->copy()->setTimezone('America/Lima')->format('d/m/Y H:i')}";

    $id = $this->postJson('/api/gyms/central/bookings', [
        'spaceId' => $space->id, 'userId' => $member->user_id,
        'startDateTime' => $startsAt->toIso8601String(), 'endDateTime' => $startsAt->copy()->addHour()->toIso8601String(),
    ])->assertCreated()->json('id');

    expect(lastActivity('Booking'))->toBe(['user_id' => $reception->user_id, 'event' => 'created', 'subject_label' => $label, 'changed_values' => null]);

    $this->deleteJson("/api/gyms/central/bookings/{$id}")->assertNoContent();

    expect(lastActivity('Booking'))->toMatchArray([
        'user_id' => $reception->user_id, 'event' => 'updated', 'changed_values' => ['status' => ['old' => 'CONFIRMED', 'new' => 'CANCELLED']],
    ]);
});

it('registra los cambios de rol con el valor anterior y el nuevo', function () {
    useGym();
    $member = joinGym();
    $admin = actingInGym(GymRole::Admin);

    $this->putJson("/api/gyms/central/members/{$member->id}/role", ['role' => 'instructor'])->assertOk();

    expect(lastActivity('GymMember'))->toEqual([
        'user_id' => $admin->user_id, 'event' => 'updated', 'subject_label' => $member->user->name,
        'changed_values' => ['role' => ['old' => 'member', 'new' => 'instructor']],
    ]);
});

it('no guarda el token de una invitación', function () {
    Notification::fake();
    useGym();
    actingInGym(GymRole::Admin);

    $this->postJson('/api/gyms/central/invitations', ['email' => 'ana@correo.test', 'role' => 'reception'])->assertCreated();
    Invitation::sole()->update(['token_hash' => str_repeat('a', 64)]);

    expect(Activity::where('subject_type', 'Invitation')->get())->toHaveCount(1)
        ->first()->subject_label->toBe('ana@correo.test');
});

it('un cambio rechazado no queda registrado', function () {
    useGym();
    $admin = actingInGym(GymRole::Admin);
    $before = Activity::count();

    $this->putJson("/api/gyms/central/members/{$admin->id}/suspension")->assertBadRequest();

    expect(Activity::count())->toBe($before);
});

it('registra lo que hace un comando sin persona asociada', function () {
    $this->artisan('gym:create', ['name' => 'Gimnasio Sur'])->assertSuccessful();

    $activity = Activity::withoutGlobalScope('gym')->sole();
    expect($activity->only(['gym_id', 'user_id', 'event', 'subject_type']))
        ->toBe(['gym_id' => Gym::sole()->id, 'user_id' => null, 'event' => 'created', 'subject_type' => 'Gym']);
});

it('el registro de un gimnasio no aparece en otro', function () {
    useGym('norte');
    Space::factory()->create();
    useGym('central');

    expect(Activity::where('subject_type', 'Space')->count())->toBe(0);
});
