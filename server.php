<?php

/**
 * Enrutador del servidor de desarrollo de PHP: entrega los archivos de public/ y el resto lo atiende Laravel.
 * Lo usan "composer serve" y "php artisan serve".
 */
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');

if ($path !== '/' && is_file(__DIR__.'/public'.$path)) {
    return false;
}

require __DIR__.'/public/index.php';
