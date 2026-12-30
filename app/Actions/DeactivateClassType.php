<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\ClassType;
use Illuminate\Support\Facades\DB;

class DeactivateClassType
{
    public function handle(ClassType $classType): void
    {
        DB::transaction(function () use ($classType): void {
            $current = ClassType::lockForUpdate()->findOrFail($classType->id);

            if ($current->schedules()->active()->exists()) {
                throw new BusinessRuleException('Hay horarios semanales con esta clase. Termínalos antes de desactivarla');
            }

            $current->update(['is_active' => false]);
        });
    }
}
