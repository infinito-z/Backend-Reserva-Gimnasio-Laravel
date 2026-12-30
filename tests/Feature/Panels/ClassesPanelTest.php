<?php

use App\Actions\EnrollInClass;
use App\Enums\ClassSessionStatus;
use App\Enums\Difficulty;
use App\Enums\EnrollmentStatus;
use App\Enums\GymRole;
use App\Filament\Gym\Resources\ClassSchedules\ManageClassSchedules;
use App\Filament\Gym\Resources\ClassSessions\ManageClassSessions;
use App\Filament\Gym\Resources\ClassTypes\ManageClassTypes;
use App\Filament\Gym\Resources\Enrollments\ManageEnrollments;
use App\Models\ClassSchedule;
use App\Models\ClassSession;
use App\Models\ClassType;
use App\Models\Space;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2027-03-01 12:00:00');
    useGym();
});

function scheduleForm(array $changes = []): array
{
    return [
        'class_type_id' => ClassType::factory()->create()->id,
        'space_id' => Space::factory()->create(['capacity' => 10])->id,
        'instructor_id' => joinGym(GymRole::Instructor)->user_id,
        'weekday' => 2,
        'start_time' => '18:30',
        'capacity' => 10,
        ...$changes,
    ];
}

it('administración crea, edita, desactiva y reactiva un tipo de clase', function () {
    actingInPanel(GymRole::Admin);

    Livewire::test(ManageClassTypes::class)
        ->callAction('create', ['name' => 'Yoga', 'duration_minutes' => 45, 'difficulty' => 'BEGINNER'])
        ->assertHasNoFormErrors();
    $type = ClassType::sole();

    Livewire::test(ManageClassTypes::class)
        ->callAction(TestAction::make('edit')->table($type), ['name' => 'Yoga suave', 'difficulty' => 'ADVANCED'])
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make('deactivate')->table($type));
    expect($type->refresh()->only(['name', 'duration_minutes', 'difficulty', 'is_active']))
        ->toBe(['name' => 'Yoga suave', 'duration_minutes' => 45, 'difficulty' => Difficulty::Advanced, 'is_active' => false]);

    Livewire::test(ManageClassTypes::class)->filterTable('is_active', false)->callAction(TestAction::make('reactivate')->table($type));
    expect($type->refresh()->is_active)->toBeTrue();
});

it('no desactiva un tipo con horarios ni repite su nombre', function () {
    actingInPanel(GymRole::Admin);
    $type = ClassType::factory()->create(['name' => 'Yoga']);
    ClassSchedule::factory()->for($type)->create();

    Livewire::test(ManageClassTypes::class)
        ->callAction(TestAction::make('deactivate')->table($type))
        ->assertNotified('Hay horarios semanales con esta clase. Termínalos antes de desactivarla');
    Livewire::test(ManageClassTypes::class)
        ->callAction('create', ['name' => 'Yoga', 'duration_minutes' => 45, 'difficulty' => 'BEGINNER'])
        ->assertNotified('Ya existe un tipo de clase con ese nombre');

    expect(ClassType::count())->toBe(1)->and($type->refresh()->is_active)->toBeTrue();
});

it('administración programa una clase semanal y luego la termina', function () {
    actingInPanel(GymRole::Admin);

    Livewire::test(ManageClassSchedules::class)
        ->callAction('create', scheduleForm())
        ->assertHasNoFormErrors()
        ->assertNotified('Horario creado, con sus clases de las próximas 4 semanas');
    $schedule = ClassSchedule::sole();
    expect($schedule->only(['weekday', 'start_time', 'capacity']))->toBe(['weekday' => 2, 'start_time' => '18:30', 'capacity' => 10])
        ->and($schedule->sessions()->upcoming()->count())->toBe(4);

    $newInstructor = joinGym(GymRole::Instructor)->user_id;
    Livewire::test(ManageClassSchedules::class)
        ->assertSee('Martes')
        ->callAction(TestAction::make('changeInstructor')->table($schedule), ['instructor_id' => $newInstructor])
        ->assertNotified('Instructor cambiado')
        ->callAction(TestAction::make('end')->table($schedule))
        ->assertNotified('Horario terminado');
    expect($schedule->refresh()->instructor_id)->toBe($newInstructor)
        ->and($schedule->sessions()->upcoming()->count())->toBe(0);
});

it('rechaza un horario inválido', function (Closure $changes, string $field) {
    actingInPanel(GymRole::Admin);

    Livewire::test(ManageClassSchedules::class)->callAction('create', scheduleForm($changes()))->assertHasFormErrors([$field]);

    expect(ClassSchedule::count())->toBe(0);
})->with([
    'hora' => [fn () => ['start_time' => '25:00'], 'start_time'],
    'día' => [fn () => ['weekday' => 8], 'weekday'],
    'sin cupos' => [fn () => ['capacity' => 0], 'capacity'],
    'dictada por un socio' => [fn () => ['instructor_id' => joinGym()->user_id], 'instructor_id'],
]);

it('explica por qué no se puede programar', function () {
    actingInPanel(GymRole::Admin);

    Livewire::test(ManageClassSchedules::class)
        ->callAction('create', scheduleForm(['capacity' => 11]))
        ->assertNotified('Los cupos no pueden superar la capacidad del espacio (10)');
});

it('recepción inscribe, retira, cambia el instructor y cancela una fecha', function () {
    actingInPanel(GymRole::Reception);
    $session = ClassSession::factory()->create(['capacity' => 1]);
    [$first, $second, $substitute] = [joinGym(), joinGym(), joinGym(GymRole::Instructor)];
    $action = fn (string $name) => TestAction::make($name)->table($session);

    Livewire::test(ManageClassSessions::class)
        ->callAction($action('enroll'), ['user_id' => $first->user_id])->assertNotified('Persona inscrita')
        ->callAction($action('enroll'), ['user_id' => $second->user_id])->assertNotified('Sin cupos: quedó en la lista de espera')
        ->callAction($action('enroll'), ['user_id' => $second->user_id])->assertNotified('Ya hay una inscripción en esta clase');
    Livewire::test(ManageClassSessions::class)->assertSee('1 de 1')->assertSee('1 en espera');

    $enrollments = $session->enrollments()->get()->keyBy('user_id');
    Livewire::test(ManageEnrollments::class)
        ->assertSee('En espera: puesto 1')
        ->callAction(TestAction::make('cancel')->table($enrollments[$first->user_id]))
        ->assertNotified('Inscripción cancelada');
    expect($enrollments[$second->user_id]->refresh()->status)->toBe(EnrollmentStatus::Confirmed);

    Livewire::test(ManageClassSessions::class)
        ->callAction($action('changeInstructor'), ['instructor_id' => $substitute->user_id])->assertNotified('Instructor cambiado')
        ->callAction($action('cancel'))->assertNotified('Clase cancelada')
        ->assertActionHidden($action('enroll'))
        ->assertActionHidden($action('cancel'));
    expect($session->refresh())->status->toBe(ClassSessionStatus::Cancelled)->instructor_id->toBe($substitute->user_id);
});

it('el enlace de una clase muestra solo a sus inscritos', function () {
    actingInPanel(GymRole::Reception);
    [$one, $other] = collect([1, 2])->map(fn () => app(EnrollInClass::class)->handle(ClassSession::factory()->create(), joinGym()->user_id));

    Livewire::withQueryParams(['filters' => ['class_session_id' => ['value' => $one->class_session_id]]])
        ->test(ManageEnrollments::class)
        ->assertCanSeeTableRecords([$one])
        ->assertCanNotSeeTableRecords([$other]);
});

it('recepción ve tipos y horarios, pero no los cambia', function () {
    actingInPanel(GymRole::Reception);
    $schedule = ClassSchedule::factory()->create();

    Livewire::test(ManageClassTypes::class)
        ->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('edit')->table($schedule->classType))
        ->assertActionHidden(TestAction::make('deactivate')->table($schedule->classType));
    Livewire::test(ManageClassSchedules::class)
        ->assertCanSeeTableRecords([$schedule])
        ->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('changeInstructor')->table($schedule))
        ->assertActionHidden(TestAction::make('end')->table($schedule));
});
