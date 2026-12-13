<?php
declare(strict_types=1);

namespace App\Web;

class Router
{
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->routes['GET'][$path] = $handler;
    }

    public function post(string $path, callable $handler): void
    {
        $this->routes['POST'][$path] = $handler;
    }

    public function dispatch(string $method, string $path): void
    {
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        if ($method === 'POST' && !hash_equals(csrf_token(), input('_csrf'))) {
            http_response_code(400);
            echo 'Invalid form token. Go back, reload the page and try again.';
            return;
        }

        if (!isset($this->routes[$method][$path])) {
            http_response_code(404);
            render('404', ['title' => 'Not found']);
            return;
        }

        $this->routes[$method][$path]();
    }
}
