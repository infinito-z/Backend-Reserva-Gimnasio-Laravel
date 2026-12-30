<?php

declare(strict_types=1);

namespace App\Support;

/** Direcciones del frontend que se envían por correo. */
class FrontendUrl
{
    public static function to(string ...$segments): string
    {
        return rtrim(config()->string('app.frontend_url'), '/').'/'.implode('/', array_map(rawurlencode(...), $segments));
    }
}
