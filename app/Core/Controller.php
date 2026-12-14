<?php

declare(strict_types=1);

abstract class Controller
{
    protected function view(string $template, array $data = [], ?string $layout = 'layout'): void
    {
        View::render($template, $data, $layout);
    }

    protected function redirect(string $path): never
    {
        $location = str_starts_with($path, APP_BASE) || str_starts_with($path, 'http')
            ? $path
            : APP_BASE . ($path === '/' ? '/' : '/' . ltrim($path, '/'));
        header('Location: ' . $location);
        exit;
    }

    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    protected function requireAuth(): void
    {
        if (!Auth::check()) {
            Session::flash('error', 'É necessário entrar no sistema.');
            $this->redirect('/login');
        }
    }

    protected function requireRole(string ...$roles): void
    {
        $this->requireAuth();
        if (!Auth::hasRole(...$roles)) {
            http_response_code(403);
            $this->view('errors/403', [], null);
            exit;
        }
    }

    protected function validateCsrf(): bool
    {
        $token = $_POST['_csrf'] ?? null;
        if (!Csrf::validate(is_string($token) ? $token : null)) {
            http_response_code(419);
            $this->view('errors/419', [], null);
            exit;
        }
        return true;
    }
}
