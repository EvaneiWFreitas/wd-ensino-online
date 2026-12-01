<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $name, array $data = [], string $layout = 'public'): void
    {
        $file = APP_PATH . '/Views/' . $name . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View não encontrada: {$name}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = (string) ob_get_clean();

        if ($layout === 'none') {
            echo $content;
            return;
        }

        $layoutFile = APP_PATH . '/Views/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new \RuntimeException("Layout não encontrado: {$layout}");
        }
        require $layoutFile;
    }
}
