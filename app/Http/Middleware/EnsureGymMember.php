<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\GymMember;
use App\Support\CurrentGym;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Exige que el usuario pertenezca al gimnasio actual. Se ejecuta después de SetCurrentGym
 * y antes de buscar los modelos de la ruta, para no revelar qué existe en el gimnasio.
 */
class EnsureGymMember
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    public function handle(Request $request, Closure $next): Response
    {
        $member = GymMember::where('user_id', $request->user()?->getAuthIdentifier())->first()
            ?? throw new NotFoundHttpException;

        if ($member->isSuspended()) {
            throw new AccessDeniedHttpException('Tu acceso a este gimnasio está suspendido');
        }

        $this->currentGym->setMember($member);

        return $next($request);
    }
}
