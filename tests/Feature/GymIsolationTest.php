<?php

use App\Actions\EnrollInClass;
use App\Enums\GymRole;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Concerns\BelongsToGym;
use App\Models\Gym;
use App\Models\GymMember;
use App\Models\Space;
use App\Models\User;
use App\Support\CurrentGym;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

const MEMBER_ID = '00000000-0000-0000-0000-000000000001';

/*
 * "central" tiene un espacio con una reserva. "norte" intenta llegar a ellos.
 * La persona es administradora de ambos: así, lo que falla es la separación de datos y no los permisos.
 * El gimnasio actual queda en "central" a propósito: si la URL no lo cambiara, las pruebas fallarían.
 */
beforeEach(function () {
    $this->travelTo('2027-03-01 12:00:00');

    $this->norte = useGym('norte');
    actingInGym(GymRole::Admin, MEMBER_ID);
    $this->central = useGym('central');
    joinGym(GymRole::Admin, MEMBER_ID);
    $this->space = Space::factory()->create(['name' => 'Box']);
    $this->booking = Booking::factory()->for($this->space)->create([
        'user_id' => MEMBER_ID,
        'starts_at' => '2027-03-01 14:00',
        'ends_at' => '2027-03-01 15:00',
    ]);
});

function boxBooking(string $spaceId): array
{
    return [
        'spaceId' => $spaceId,
        'userId' => MEMBER_ID,
        'startDateTime' => '2027-03-01T14:00:00Z',
        'endDateTime' => '2027-03-01T15:00:00Z',
    ];
}

it('no encuentra datos de otro gimnasio', function (string $method, string $path) {
    $session = ClassSession::factory()->create();
    $enrollment = app(EnrollInClass::class)->handle($session, MEMBER_ID);
    $path = strtr($path, ['{session}' => $session->id, '{enrollment}' => $enrollment->id, '{space}' => $this->space->id, '{booking}' => $this->booking->id, '{member}' => joinGym()->id]);

    $this->json($method, "/api/gyms/norte/{$path}", $method === 'PUT' ? ['role' => 'instructor'] : [])
        ->assertNotFound()
        ->assertExactJson(['message' => 'Recurso no encontrado']);

    expect($this->space->refresh()->is_active)->toBeTrue()
        ->and($this->booking->refresh()->status->value)->toBe('CONFIRMED')
        ->and($enrollment->refresh()->status->value)->toBe('CONFIRMED');
})->with([
    ['GET', 'spaces/{space}'],
    ['DELETE', 'spaces/{space}'],
    ['GET', 'bookings/{booking}'],
    ['DELETE', 'bookings/{booking}'],
    ['POST', 'sessions/{session}/enrollments'],
    ['DELETE', 'enrollments/{enrollment}'],
    ['PUT', 'members/{member}/role'],
    ['PUT', 'members/{member}/suspension'],
    ['DELETE', 'members/{member}/suspension'],
]);

it('no lista datos de otro gimnasio', function (string $path) {
    $this->getJson("/api/gyms/central/{$path}")->assertOk()->assertJsonCount(1);
    $this->getJson("/api/gyms/norte/{$path}")->assertOk()->assertJsonCount(0);
})->with([
    'spaces',
    'spaces/available?startDateTime=2027-03-01T16:00:00Z&endDateTime=2027-03-01T17:00:00Z',
    'bookings/mine',
    'bookings/user/'.MEMBER_ID,
]);

it('no muestra clases ni inscripciones de otro gimnasio', function () {
    app(EnrollInClass::class)->handle(ClassSession::factory()->create(), MEMBER_ID);

    foreach (['central' => 1, 'norte' => 0] as $gym => $count) {
        $this->getJson("/api/gyms/{$gym}/enrollments/mine")->assertOk()->assertJsonCount($count);
        $response = $this->getJson("/api/gyms/{$gym}/schedule?from=2027-03-01&to=2027-03-07")->assertOk();

        expect($response->json('sessions'))->toHaveCount($count)
            ->and($response->json('enrollments'))->toHaveCount($count)
            // La reserva y la clase, cada una en su espacio.
            ->and($response->json('spaces'))->toHaveCount($count * 2)
            ->and($response->json('occupied'))->toHaveCount($count * 2);
    }
});

it('no inscribe a una persona que solo es de otro gimnasio', function () {
    $outsider = joinGym();
    app(CurrentGym::class)->set($this->norte);
    $session = ClassSession::factory()->create();

    $this->postJson("/api/gyms/norte/sessions/{$session->id}/enrollments", ['userId' => $outsider->user_id])->assertStatus(400);
    $this->assertDatabaseCount('enrollments', 0);
});

it('la membresía de un gimnasio no sirve en otro', function () {
    $userId = joinGym()->user_id;
    app(CurrentGym::class)->set($this->norte);
    GymMember::factory()->create(['user_id' => $userId]);
    $session = ClassSession::factory()->create();
    Sanctum::actingAs(User::findOrFail($userId));

    $this->postJson("/api/gyms/norte/sessions/{$session->id}/enrollments")->assertStatus(400)
        ->assertJson(['message' => 'No hay una membresía vigente para el 02/03/2027']);

    foreach (['central' => 1, 'norte' => 0] as $gym => $count) {
        $this->getJson("/api/gyms/{$gym}/memberships/mine")->assertOk()->assertJsonCount($count);
        $this->getJson("/api/gyms/{$gym}/plans")->assertOk()->assertJsonCount($count);
    }
});

it('no muestra a las personas de otro gimnasio', function () {
    $email = joinGym()->user->email;

    expect($this->getJson('/api/gyms/central/members')->assertOk()->json('*.email'))->toContain($email)
        ->and($this->getJson('/api/gyms/norte/members')->assertOk()->json('*.email'))->not->toContain($email);
});

it('no reserva un espacio de otro gimnasio', function () {
    $this->postJson('/api/gyms/norte/bookings', [...boxBooking($this->space->id), 'startDateTime' => '2027-03-02T14:00:00Z', 'endDateTime' => '2027-03-02T15:00:00Z'])
        ->assertStatus(400)
        ->assertExactJson(['message' => 'El espacio no está disponible en el período solicitado']);
});

it('permite el mismo nombre y el mismo horario en dos gimnasios', function () {
    $space = $this->postJson('/api/gyms/norte/spaces', ['name' => 'Box', 'capacity' => 10, 'type' => 3])->assertCreated();
    $this->postJson('/api/gyms/norte/bookings', boxBooking($space->json('id')))->assertCreated();

    expect($this->booking->refresh()->status->value)->toBe('CONFIRMED');
    $this->assertDatabaseHas('bookings', ['gym_id' => $this->norte->id, 'space_id' => $space->json('id')]);
});

it('ignora un gimnasio enviado en los datos', function () {
    $this->postJson('/api/gyms/norte/spaces', ['name' => 'Nueva', 'capacity' => 10, 'type' => 3, 'gym_id' => $this->central->id, 'gymId' => $this->central->id])
        ->assertCreated();

    $this->assertDatabaseHas('spaces', ['name' => 'Nueva', 'gym_id' => $this->norte->id]);
});

it('la base de datos rechaza una reserva que mezcla gimnasios', function (Closure $data, string $constraint) {
    expect(fn () => DB::table('bookings')->insert([
        'id' => Str::uuid7(),
        ...$data->call($this),
        'starts_at' => '2027-03-05 14:00',
        'ends_at' => '2027-03-05 15:00',
        'status' => 'CONFIRMED',
    ]))->toThrow(QueryException::class, $constraint);
})->with([
    'espacio ajeno' => [fn () => ['gym_id' => $this->norte->id, 'space_id' => $this->space->id, 'user_id' => MEMBER_ID], 'bookings_gym_id_space_id_foreign'],
    'persona ajena' => [fn () => ['gym_id' => $this->central->id, 'space_id' => $this->space->id, 'user_id' => User::factory()->create()->id], 'bookings_gym_id_user_id_foreign'],
]);

it('falla al consultar o crear sin un gimnasio actual', function (Closure $operation) {
    app()->forgetInstance(CurrentGym::class);

    expect($operation)->toThrow(LogicException::class);
})->with([
    'consultar' => [fn () => Space::count()],
    'crear' => [fn () => Space::create(['name' => 'X', 'capacity' => 1, 'type' => 3])],
]);

it('todo modelo nuevo pertenece a un gimnasio, salvo los globales', function () {
    $global = [Gym::class, User::class];

    $unscoped = collect(File::files(app_path('Models')))
        ->map(fn ($file) => 'App\\Models\\'.$file->getFilenameWithoutExtension())
        ->reject(fn ($model) => in_array(BelongsToGym::class, class_uses_recursive($model), true))
        ->diff($global);

    expect($unscoped->all())->toBe([]);
});
