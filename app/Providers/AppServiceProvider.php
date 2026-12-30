<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\CurrentGym;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(CurrentGym::class);
    }

    public function boot(): void
    {
        // En desarrollo, falla ante lazy loading o atributos inexistentes.
        Model::shouldBeStrict(! $this->app->isProduction());

        // El frontend espera el recurso directo, sin la clave "data".
        JsonResource::withoutWrapping();

        // Por correo frena los intentos sobre una cuenta; por IP, probar muchas cuentas.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.Str::lower(trim(is_string($email = $request->input('email')) ? $email : '')).'|'.$request->ip()),
            Limit::perMinute(20)->by('login:'.$request->ip()),
        ]);

        // Para lo que crea cuentas o envía correos.
        RateLimiter::for('mail', fn (Request $request) => Limit::perMinute(5)->by('mail:'.$request->ip()));
    }
}
