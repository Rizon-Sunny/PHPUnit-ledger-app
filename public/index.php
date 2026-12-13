<?php
declare(strict_types=1);

// PHP's dev server: when started with this file as the router script, let it
// serve real files (css, images) itself instead of sending them through the router.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file)) {
        return false;
    }
}

require __DIR__ . '/../vendor/autoload.php';

use App\Web\Router;

session_start();

$router = new Router();

require __DIR__ . '/../routes.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

$router->dispatch($_SERVER['REQUEST_METHOD'], $path);
