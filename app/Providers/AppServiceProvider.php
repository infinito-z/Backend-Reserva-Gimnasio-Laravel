<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\CurrentGym;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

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
    }
}
