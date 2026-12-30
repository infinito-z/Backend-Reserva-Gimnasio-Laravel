<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\ClassSessions;

use Filament\Resources\Pages\ManageRecords;

class ManageClassSessions extends ManageRecords
{
    protected static string $resource = ClassSessionResource::class;

    protected static ?string $title = 'Clases';
}
