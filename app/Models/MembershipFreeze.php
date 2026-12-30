<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToGym;
use App\Models\Concerns\RecordsActivity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Días en que una membresía no corre, ambos inclusive.
 *
 * @property string $starts_on
 * @property string $ends_on
 */
#[Fillable(['membership_id', 'starts_on', 'ends_on'])]
class MembershipFreeze extends Model
{
    use BelongsToGym, HasUuids, RecordsActivity;

    /** @return BelongsTo<Membership, $this> */
    public function membership(): BelongsTo
    {
        return $this->belongsTo(Membership::class);
    }

    public function activityLabel(): string
    {
        return implode(' · ', [
            $this->membership()->firstOrFail()->activityLabel(),
            CarbonImmutable::parse($this->starts_on)->format('d/m/Y').' al '.CarbonImmutable::parse($this->ends_on)->format('d/m/Y'),
        ]);
    }
}
