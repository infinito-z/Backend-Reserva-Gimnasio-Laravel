<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Spaces;

use App\Actions\CreateSpace;
use App\Filament\RunsBusinessActions;
use App\Models\Space;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageSpaces extends ManageRecords
{
    use RunsBusinessActions;

    protected static string $resource = SpaceResource::class;

    protected static ?string $title = 'Espacios';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false)->using(fn (array $data, CreateSpace $createSpace): Space => self::attempt(
                fn (): Space => $createSpace->handle(...SpaceResource::attributes($data)),
            )),
        ];
    }
}
