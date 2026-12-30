<?php

declare(strict_types=1);

namespace App\Actions;

use App\Exceptions\BusinessRuleException;
use App\Models\ClassSession;

/** Solo para esa fecha. */
class ChangeSessionInstructor
{
    public function __construct(private readonly EnsureInstructor $ensureInstructor) {}

    public function handle(ClassSession $session, string $instructorId): void
    {
        if (! $session->isOpen()) {
            throw new BusinessRuleException('La clase ya empezó o está cancelada');
        }

        $this->ensureInstructor->handle($instructorId);
        $session->update(['instructor_id' => $instructorId]);
    }
}
