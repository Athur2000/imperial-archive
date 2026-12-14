<?php

declare(strict_types=1);

final class View
{
    public static function render(string $template, array $data = [], ?string $layout = 'layout'): void
    {
        extract($data, EXTR_SKIP);
        $viewFile = BASE_PATH . '/app/Views/' . trim($template, '/') . '.php';
        if (!is_file($viewFile)) {
            http_response_code(500);
            throw new RuntimeException('View não encontrada: ' . htmlspecialchars($template));
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout !== null) {
            $layoutFile = BASE_PATH . '/app/Views/layouts/' . trim($layout, '/') . '.php';
            if (!is_file($layoutFile)) {
                throw new RuntimeException('Layout não encontrado.');
            }
            require $layoutFile;
            return;
        }

        echo $content;
    }

    public static function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
