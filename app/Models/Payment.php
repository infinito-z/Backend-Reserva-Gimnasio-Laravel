<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Models\Concerns\BelongsToGym;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pago de una membresía. No se borra: se anula.
 *
 * @property PaymentMethod $method
 * @property-read User|null $recordedBy
 */
#[Fillable(['membership_id', 'amount_cents', 'method', 'operation_number', 'recorded_by', 'voided_at'])]
class Payment extends Model
{
    use BelongsToGym, HasUuids;

    /** @return BelongsTo<User, $this> */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'method' => PaymentMethod::class,
            'voided_at' => 'immutable_datetime',
        ];
    }
}
