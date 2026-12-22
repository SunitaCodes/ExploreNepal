<?php
/**
 * View - renders a PHP template from app/views inside the shared layout.
 *
 * layout('header') / layout('footer') are used by the templates themselves so
 * that each page can decide its own <head> data (title, description).
 */

declare(strict_types=1);

class View
{
    private static array $shared = [];

    /** Make a value available to every view (e.g. the current user). */
    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function shared(string $key, mixed $default = null): mixed
    {
        return self::$shared[$key] ?? $default;
    }

    /** Render a view file with the given data and return the output. */
    public static function render(string $template, array $data = []): string
    {
        $file = APP_PATH . '/views/' . str_replace('.', '/', $template) . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("View not found: {$template}");
        }

        extract(array_merge(self::$shared, $data), EXTR_SKIP);
        ob_start();
        require $file;
        return (string) ob_get_clean();
    }

    /** Echo a partial (used inside templates). */
    public static function partial(string $template, array $data = []): void
    {
        echo self::render($template, $data);
    }

    /** Render and echo a full page. */
    public static function display(string $template, array $data = []): void
    {
        echo self::render($template, $data);
    }
}
