<?php

declare(strict_types=1);

define('APP_BASE', '/IMPERIAL%20ARCHIVES');
require dirname(__DIR__) . '/app/Core/Router.php';

final class RouterProbeController
{
    public function index(): void
    {
        echo 'home';
    }
}

foreach ([
    '/IMPERIAL%20ARCHIVES/',
    '/IMPERIAL ARCHIVES/',
    '/IMPERIAL%20ARCHIVES',
    '/IMPERIAL%20ARCHIVES/index.php',
    '/',
] as $path) {
    $router = new Router();
    $router->get('/', [RouterProbeController::class, 'index']);
    ob_start();
    $router->dispatch($path, 'GET');
    $result = ob_get_clean();
    if ($result !== 'home') {
        throw new RuntimeException('The application base path did not resolve: ' . $path);
    }
}

echo "RouterBasePathTest: OK\n";
