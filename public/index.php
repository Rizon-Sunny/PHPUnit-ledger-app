<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Web\Router;

session_start();

$router = new Router();

require __DIR__ . '/../routes.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$router->dispatch($_SERVER['REQUEST_METHOD'], $path);
