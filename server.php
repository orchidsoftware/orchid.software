<?php

/**
 * Laravel - A PHP Framework For Web Artisans
 *
 * @author   Taylor Otwell <taylor@laravel.com>
 */
$uri = urldecode(
    parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)
);

// This file allows us to emulate Apache's "mod_rewrite" functionality from the
// built-in PHP web server. This provides a convenient way to test a Laravel
// application without having installed a "real" web server software here.
$public = __DIR__.'/public';
$path = str_contains($uri, "\0") ? false : realpath($public.$uri);

if ($path !== false && str_starts_with($path, $public.DIRECTORY_SEPARATOR)) {
    return false;
}

require_once __DIR__.'/public/index.php';
