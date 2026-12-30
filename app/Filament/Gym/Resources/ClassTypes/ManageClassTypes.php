<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\ClassTypes;

use App\Actions\SaveClassType;
use App\Filament\RunsBusinessActions;
use App\Models\ClassType;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageClassTypes extends ManageRecords
{
    use RunsBusinessActions;

    protected static string $resource = ClassTypeResource::class;

    protected static ?string $title = 'Tipos de clase';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false)->using(fn (array $data, SaveClassType $saveClassType): ClassType => self::attempt(
                fn (): ClassType => $saveClassType->handle(new ClassType, ...ClassTypeResource::attributes($data)),
            )),
        ];
    }
}
