<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Gym;
use App\Models\GymMember;
use App\Support\CurrentGym;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Lleva el gimnasio elegido en el panel a CurrentGym, para usar los mismos filtros y permisos que la API.
 *
 * Se ejecuta en cada petición de Livewire: un cambio de rol o una suspensión se aplican de inmediato.
 */
class SetPanelGym
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    public function handle(Request $request, Closure $next): Response
    {
        $gym = Filament::getTenant();

        if (! $gym instanceof Gym) {
            throw new NotFoundHttpException;
        }

        $this->currentGym->set($gym);
        $this->currentGym->setMember(
            GymMember::active()->where('user_id', Filament::auth()->id())->first() ?? throw new NotFoundHttpException,
        );

        return $next($request);
    }
}
