<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Members;

use App\Actions\InviteStaff;
use App\Enums\GymRole;
use App\Filament\InviteStaffAction;
use App\Models\Invitation;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Gate;

class ManageMembers extends ManageRecords
{
    protected static string $resource = MemberResource::class;

    protected static ?string $title = 'Personas';

    protected function getHeaderActions(): array
    {
        return [
            InviteStaffAction::make()
                ->authorize(fn (): bool => Gate::allows('create', Invitation::class))
                ->action(function (Action $action, array $data, InviteStaff $inviteStaff): void {
                    $inviteStaff->handle($data['email'], GymRole::from($data['role']));
                    $action->success();
                }),
        ];
    }
}
