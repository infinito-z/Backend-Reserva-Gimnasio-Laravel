<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToGym;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Quién hizo qué y cuándo. Solo se agregan registros: no se editan ni se borran.
 *
 * @property array<string, array{old: mixed, new: mixed}>|null $changes
 * @property-read User|null $user
 */
#[Fillable(['gym_id', 'user_id', 'event', 'subject_type', 'subject_id', 'subject_label', 'changes'])]
class Activity extends Model
{
    use BelongsToGym, HasUuids;

    public const UPDATED_AT = null;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }
}
