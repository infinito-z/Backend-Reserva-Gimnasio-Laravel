<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Activities;

use Filament\Resources\Pages\ManageRecords;

class ManageActivities extends ManageRecords
{
    protected static string $resource = ActivityResource::class;

    protected static ?string $title = 'Registro de actividad';
}
