<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // En desarrollo, falla ante lazy loading o atributos inexistentes.
        Model::shouldBeStrict(! $this->app->isProduction());

        // El frontend espera el recurso directo, sin la clave "data".
        JsonResource::withoutWrapping();
    }
}
