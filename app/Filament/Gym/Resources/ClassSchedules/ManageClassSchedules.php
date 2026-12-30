<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\ClassSchedules;

use App\Actions\CreateClassSchedule;
use App\Filament\RunsBusinessActions;
use App\Models\ClassSchedule;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageClassSchedules extends ManageRecords
{
    use RunsBusinessActions;

    protected static string $resource = ClassScheduleResource::class;

    protected static ?string $title = 'Horario semanal';

    protected ?string $subheading = 'Cada horario se repite todas las semanas. Para cambiar una sola fecha, ve a Clases.';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->createAnother(false)
                ->successNotificationTitle('Horario creado, con sus clases de las próximas 4 semanas')
                ->using(fn (array $data, CreateClassSchedule $createClassSchedule): ClassSchedule => self::attempt(
                    fn (): ClassSchedule => $createClassSchedule->handle(
                        classTypeId: $data['class_type_id'],
                        spaceId: $data['space_id'],
                        instructorId: $data['instructor_id'],
                        weekday: (int) $data['weekday'],
                        startTime: $data['start_time'],
                        capacity: (int) $data['capacity'],
                    ),
                )),
        ];
    }
}
