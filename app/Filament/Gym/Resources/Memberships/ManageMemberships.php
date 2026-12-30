<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\Memberships;

use App\Filament\Gym\RegisterMembershipAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMemberships extends ManageRecords
{
    protected static string $resource = MembershipResource::class;

    protected static ?string $title = 'Membresías';

    protected function getHeaderActions(): array
    {
        return [RegisterMembershipAction::make()];
    }
}
