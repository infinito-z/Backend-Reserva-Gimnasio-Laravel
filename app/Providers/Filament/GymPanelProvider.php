<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use App\Http\Middleware\SetPanelGym;
use App\Models\Gym;
use Filament\Panel;

/** Panel de cada gimnasio, para recepción y administración. */
class GymPanelProvider extends BasePanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $this->configure($panel)
            ->default()
            ->id('gym')
            ->path('panel')
            ->brandName('Panel del gimnasio')
            ->tenant(Gym::class, slugAttribute: 'slug')
            // Sin el prefijo, un gimnasio llamado "login" chocaría con la página de acceso.
            ->tenantRoutePrefix('g')
            ->tenantMiddleware([SetPanelGym::class], isPersistent: true)
            ->discoverResources(in: app_path('Filament/Gym/Resources'), for: 'App\\Filament\\Gym\\Resources');
    }
}
