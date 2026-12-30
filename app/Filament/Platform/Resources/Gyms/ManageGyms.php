<?php

declare(strict_types=1);

namespace App\Filament\Platform\Resources\Gyms;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGyms extends ManageRecords
{
    protected static string $resource = GymResource::class;

    protected static ?string $title = 'Gimnasios';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false)
                ->successNotificationTitle('Gimnasio creado. Falta invitar a su administrador.'),
        ];
    }
}
