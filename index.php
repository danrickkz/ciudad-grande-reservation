<?php
// Front controller: Apache sends every request that isn't a real file in public/ here.
declare(strict_types=1);

define('ROOT', __DIR__ . '/_private');
define('BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/')); // '' at a domain root, '/ReservationSite' under an alias

/** Absolute URL path for a route or a file in public/, e.g. url('/admin/login'). */
function url(string $path = '/'): string
{
    return BASE . '/' . ltrim($path, '/');
}

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/');
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . $path)) return false; // `php -S` dev server: serve assets as-is
if (BASE !== '' && str_starts_with($path, BASE)) $path = substr($path, strlen(BASE));
$path = '/' . trim($path, '/');

$routes = require ROOT . '/routes/web.php';
if (!isset($routes[$path])) {
    http_response_code(404);
    $path = null;
}
require ROOT . '/' . ($path === null ? 'resources/views/errors/404.php' : $routes[$path]);
