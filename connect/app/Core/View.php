<?php
declare(strict_types=1);
namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layout'): void
    {
        $content = self::partial($view, $data);
        if ($layout === '') { echo $content; return; }
        echo self::partial($layout, $data + ['content' => $content, 'view' => $view]);
    }

    public static function partial(string $view, array $data = []): string
    {
        $file = APP_ROOT . '/app/Views/' . $view . '.php';
        if (!is_file($file)) throw new \RuntimeException("View not found: $view");
        extract($data, EXTR_SKIP);
        ob_start();
        include $file;
        return (string) ob_get_clean();
    }
}
