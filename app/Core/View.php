<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /**
 * @param array<string, mixed> $data
 */
/** @param array<string, mixed> $data */
public static function render(
        string $view,
        array $data = [],
        string $layout = 'layouts/main'
    ): string {
        $viewFile = dirname(__DIR__) . '/Views/' . $view . '.php';

        $layoutFile = dirname(__DIR__) . '/Views/' . $layout . '.php';

        if (!is_file($viewFile) || !is_file($layoutFile)) {
            throw new \RuntimeException('View file not found.');
        }

        extract($data, EXTR_SKIP);

        ob_start();

        require $viewFile;

        $content = ob_get_clean();

        ob_start();

        require $layoutFile;

        return (string) ob_get_clean();
    }

    public static function e(mixed $value): string
    {
        return htmlspecialchars(
            (string) $value,
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );
    }
}
