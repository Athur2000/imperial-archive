<?php

declare(strict_types=1);

final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, array $handler): void
    {
        $this->routes[$method][$path] = $handler;
    }

    public function dispatch(string $path, string $method): void
    {
        $base = rtrim(rawurldecode(APP_BASE), '/');
        $path = rawurldecode($path);
        $indexPath = $base === '' ? '/index.php' : $base . '/index.php';
        if ($path === $indexPath) {
            $path = $base === '' ? '/' : $base;
        }
        if ($path === $base) {
            $path = '/';
        } elseif (str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        }

        $handler = $this->routes[$method][$path] ?? null;
        if ($handler === null) {
            http_response_code(404);
            $this->renderNotFound();
            return;
        }

        [$class, $methodName] = $handler;
        (new $class())->{$methodName}();
    }

    private function renderNotFound(): void
    {
        if (is_file(BASE_PATH . '/app/Views/errors/404.php')) {
            View::render('errors/404', [], null);
        } else {
            echo '404';
        }
    }
}
