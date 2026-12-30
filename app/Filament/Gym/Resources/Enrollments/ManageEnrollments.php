<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Enrollments;

use Filament\Resources\Pages\ManageRecords;

class ManageEnrollments extends ManageRecords
{
    protected static string $resource = EnrollmentResource::class;

    protected static ?string $title = 'Inscripciones';
}
