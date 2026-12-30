<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Gym;
use App\Support\CurrentGym;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Define el gimnasio actual a partir de {gym} en la URL.
 *
 * Debe ejecutarse antes de que Laravel busque los modelos de la ruta,
 * para que {space} o {booking} solo se encuentren dentro de ese gimnasio.
 */
class SetCurrentGym
{
    public function __construct(private readonly CurrentGym $currentGym) {}

    public function handle(Request $request, Closure $next): Response
    {
        $gym = Gym::active()->where('slug', $request->route('gym'))->first()
            ?? throw new NotFoundHttpException;

        $this->currentGym->set($gym);

        // Los controladores usan CurrentGym; así no reciben el parámetro en cada método.
        $request->route()?->forgetParameter('gym');

        return $next($request);
    }
}
