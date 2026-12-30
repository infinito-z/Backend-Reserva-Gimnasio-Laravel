<?php

use App\Actions\EnrollInClass;
use App\Enums\GymRole;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\GymMember;
use App\Models\Space;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

const FORBIDDEN = ['message' => 'No tienes permiso para esta acción'];

beforeEach(function () {
    Notification::fake();
    $this->travelTo('2027-03-01 12:00:00');
    useGym();
});

function bookingFor(?string $userId): array
{
    return [
        'spaceId' => Space::factory()->create()->id,
        'userId' => $userId,
        'startDateTime' => '2027-03-01T14:00:00Z',
        'endDateTime' => '2027-03-01T15:00:00Z',
    ];
}

function enrollmentOf(GymMember $member): string
{
    return app(EnrollInClass::class)->handle(ClassSession::factory()->create(), $member->user_id)->id;
}

/*
 * La tabla de permisos del plan. Cada acción recibe a quien la pide y devuelve
 * [método, ruta, datos]; al lado, los roles que pueden hacerla.
 */
$everyone = GymRole::cases();
$frontDesk = [GymRole::Reception, GymRole::Admin];
$admin = [GymRole::Admin];

$actions = [
    'ver espacios' => [$everyone, fn () => ['GET', 'spaces']],
    'ver un espacio' => [$everyone, fn () => ['GET', 'spaces/'.Space::factory()->create()->id]],
    'ver disponibilidad' => [$everyone, fn () => ['GET', 'spaces/available?startDateTime=2027-03-01T14:00:00Z&endDateTime=2027-03-01T15:00:00Z']],
    'reservar para sí' => [$everyone, fn (GymMember $me) => ['POST', 'bookings', bookingFor($me->user_id)]],
    'listar sus reservas' => [$everyone, fn () => ['GET', 'bookings/mine']],
    'listar sus reservas por id' => [$everyone, fn (GymMember $me) => ['GET', 'bookings/user/'.$me->user_id]],
    'ver una reserva propia' => [$everyone, fn (GymMember $me) => ['GET', 'bookings/'.Booking::factory()->create(['user_id' => $me->user_id])->id]],
    'cancelar una reserva propia' => [$everyone, fn (GymMember $me) => ['DELETE', 'bookings/'.Booking::factory()->create(['user_id' => $me->user_id])->id]],
    'reservar por otro' => [$frontDesk, fn () => ['POST', 'bookings', bookingFor(joinGym()->user_id)]],
    'listar reservas de otro' => [$frontDesk, fn () => ['GET', 'bookings/user/'.joinGym()->user_id]],
    'ver una reserva de otro' => [$frontDesk, fn () => ['GET', 'bookings/'.Booking::factory()->create()->id]],
    'cancelar una reserva de otro' => [$frontDesk, fn () => ['DELETE', 'bookings/'.Booking::factory()->create()->id]],
    'ver el calendario' => [$everyone, fn () => ['GET', 'schedule?from=2027-03-01&to=2027-03-07']],
    'inscribirse a una clase' => [$everyone, fn () => ['POST', 'sessions/'.ClassSession::factory()->create()->id.'/enrollments']],
    'ver los planes' => [$everyone, fn () => ['GET', 'plans']],
    'ver sus membresías' => [$everyone, fn () => ['GET', 'memberships/mine']],
    'listar sus inscripciones' => [$everyone, fn () => ['GET', 'enrollments/mine']],
    'cancelar su inscripción' => [$everyone, fn (GymMember $me) => ['DELETE', 'enrollments/'.enrollmentOf($me)]],
    'inscribir a otro' => [$frontDesk, fn () => ['POST', 'sessions/'.ClassSession::factory()->create()->id.'/enrollments', ['userId' => joinGym()->user_id]]],
    'cancelar la inscripción de otro' => [$frontDesk, fn () => ['DELETE', 'enrollments/'.enrollmentOf(joinGym())]],
    'listar personas' => [$frontDesk, fn () => ['GET', 'members']],
    'suspender a un socio' => [$frontDesk, fn () => ['PUT', 'members/'.joinGym()->id.'/suspension']],
    'reactivar a un socio' => [$frontDesk, fn () => ['DELETE', 'members/'.GymMember::factory()->suspended()->create()->id.'/suspension']],
    'suspender a personal' => [$admin, fn () => ['PUT', 'members/'.joinGym(GymRole::Instructor)->id.'/suspension']],
    'crear un espacio' => [$admin, fn () => ['POST', 'spaces', ['name' => 'Nuevo', 'capacity' => 5, 'type' => 3]]],
    'desactivar un espacio' => [$admin, fn () => ['DELETE', 'spaces/'.Space::factory()->create()->id]],
    'invitar personal' => [$admin, fn () => ['POST', 'invitations', ['email' => 'nuevo@correo.test', 'role' => 'instructor']]],
    'cambiar un rol' => [$admin, fn () => ['PUT', 'members/'.joinGym()->id.'/role', ['role' => 'instructor']]],
];

$cells = [];
foreach ($actions as $name => [$allowed, $request]) {
    foreach (GymRole::cases() as $role) {
        $cells["{$name} como {$role->value}"] = [$role, in_array($role, $allowed, true), $request];
    }
}

it('respeta la tabla de permisos', function (GymRole $role, bool $allowed, Closure $request) {
    [$method, $path, $data] = [...$request(actingInGym($role)), []];

    $response = $this->json($method, "/api/gyms/central/{$path}", $data);

    $allowed
        ? $response->assertSuccessful()
        : $response->assertForbidden()->assertExactJson(FORBIDDEN);
})->with($cells);

it('revisa el permiso antes que los datos enviados', function () {
    actingInGym();

    $this->postJson('/api/gyms/central/spaces')->assertForbidden();
    $this->postJson('/api/gyms/central/invitations')->assertForbidden();
});

/** Rutas de un gimnasio que exigen pertenecer a él, tomadas de la aplicación para incluir las futuras. */
function memberRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($route) => str_starts_with($route->uri(), 'api/gyms/{gym}/') && ! str_ends_with($route->uri(), '/join'))
        ->map(fn ($route) => [$route->methods()[0], '/'.preg_replace('/\{(?!gym)\w+\}/', fake()->uuid(), str_replace('{gym}', 'central', $route->uri()))])
        ->values()
        ->all();
}

it('exige sesión en todo lo que no es público', function () {
    expect(memberRoutes())->toHaveCount(21);

    foreach ([...memberRoutes(), ['POST', '/api/gyms/central/join'], ['GET', '/api/auth/me'], ['POST', '/api/auth/logout'], ['POST', '/api/invitations/x/accept']] as [$method, $path]) {
        $this->json($method, $path)->assertUnauthorized()->assertExactJson(['message' => 'Inicia sesión para continuar']);
    }
});

it('responde 404 a quien no pertenece al gimnasio, aunque administre otro', function () {
    useGym('norte');
    actingInGym(GymRole::Admin);

    foreach (memberRoutes() as [$method, $path]) {
        $this->json($method, $path)->assertNotFound()->assertExactJson(['message' => 'Recurso no encontrado']);
    }
});

it('bloquea a quien está suspendido, solo en ese gimnasio', function () {
    $user = User::factory()->create();
    GymMember::factory()->for($user)->role(GymRole::Admin)->suspended()->create();
    useGym('norte');
    GymMember::factory()->for($user)->create();
    Sanctum::actingAs($user);

    foreach (memberRoutes() as [$method, $path]) {
        $this->json($method, $path)->assertForbidden()->assertExactJson(['message' => 'Tu acceso a este gimnasio está suspendido']);
    }
    $this->getJson('/api/gyms/norte/spaces')->assertOk();
});
