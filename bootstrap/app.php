<?php

use App\Exceptions\ValidationErrorResponse;
use App\Http\Controllers\HealthController;
use App\Http\Middleware\EnsureGymMember;
use App\Http\Middleware\SetCurrentGym;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        then: function (): void {
            // El frontend consulta /health en la raíz, fuera de /api.
            Route::get('/health', HealthController::class);
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Es una API: no hay página de inicio de sesión a la cual redirigir.
        $middleware->redirectGuestsTo(fn (): ?string => null);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: SetCurrentGym::class);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: EnsureGymMember::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (): bool => true);
        $exceptions->render(fn (ValidationException $e) => ValidationErrorResponse::from($e));
        // El mensaje por defecto expone el nombre interno del modelo.
        $exceptions->render(fn (NotFoundHttpException $e) => response()->json(['message' => 'Recurso no encontrado'], 404));
        // Laravel convierte así lo que rechaza una policy; los demás 403 traen su propio mensaje.
        $exceptions->render(fn (AccessDeniedHttpException $e) => response()->json([
            'message' => $e->getPrevious() instanceof AuthorizationException ? 'No tienes permiso para esta acción' : $e->getMessage(),
        ], 403));
        $exceptions->render(fn (AuthenticationException $e) => response()->json(['message' => 'Inicia sesión para continuar'], 401));
        $exceptions->render(fn (ThrottleRequestsException $e) => response()->json(
            ['message' => 'Demasiados intentos. Espera un minuto y vuelve a probar'], 429, $e->getHeaders(),
        ));
    })->create();
