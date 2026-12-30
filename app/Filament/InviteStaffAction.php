<?php

declare(strict_types=1);

namespace App\Filament;

use App\Enums\GymRole;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/** Formulario de invitación. Quien lo usa define el permiso y el gimnasio. */
class InviteStaffAction
{
    public static function make(): Action
    {
        return Action::make('invite')
            ->label('Invitar personal')
            ->icon(Heroicon::OutlinedEnvelope)
            ->modalDescription('Recibirá un enlace que sirve una vez y vence en 7 días.')
            ->modalSubmitActionLabel('Invitar')
            ->schema([
                TextInput::make('email')->label('Correo')->email()->required()->maxLength(255)
                    ->dehydrateStateUsing(fn (string $state): string => mb_strtolower(trim($state))),
                Select::make('role')->label('Rol')->required()->default(GymRole::Admin->value)
                    ->options([
                        GymRole::Instructor->value => GymRole::Instructor->getLabel(),
                        GymRole::Reception->value => GymRole::Reception->getLabel(),
                        GymRole::Admin->value => GymRole::Admin->getLabel(),
                    ]),
            ])
            ->successNotificationTitle('Invitación enviada');
    }
}
