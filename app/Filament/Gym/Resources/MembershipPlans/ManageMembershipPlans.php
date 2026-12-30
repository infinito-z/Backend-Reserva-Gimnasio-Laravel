<?php

declare(strict_types=1);

namespace App\Filament\Gym\Resources\MembershipPlans;

use App\Actions\SaveMembershipPlan;
use App\Filament\RunsBusinessActions;
use App\Models\MembershipPlan;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMembershipPlans extends ManageRecords
{
    use RunsBusinessActions;

    protected static string $resource = MembershipPlanResource::class;

    protected static ?string $title = 'Planes';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false)->using(fn (array $data, SaveMembershipPlan $savePlan): MembershipPlan => self::attempt(
                fn (): MembershipPlan => $savePlan->handle(new MembershipPlan, ...MembershipPlanResource::attributes($data)),
            )),
        ];
    }
}
