<?php

declare(strict_types=1);

namespace App\Providers\Filament;

use Filament\Panel;

/** Panel de quien administra la plataforma. No da acceso a los datos de los gimnasios. */
class PlatformPanelProvider extends BasePanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $this->configure($panel)
            ->id('platform')
            ->path('plataforma')
            ->brandName('Plataforma')
            ->discoverResources(in: app_path('Filament/Platform/Resources'), for: 'App\\Filament\\Platform\\Resources');
    }
}
