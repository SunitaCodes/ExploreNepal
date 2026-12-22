<?php
/**
 * Flash - one-time session messages (success / error / info).
 */

declare(strict_types=1);

class Flash
{
    private const KEY = '_flash';

    public static function success(string $message): void
    {
        self::add('success', $message);
    }

    public static function error(string $message): void
    {
        self::add('error', $message);
    }

    public static function info(string $message): void
    {
        self::add('info', $message);
    }

    private static function add(string $type, string $message): void
    {
        $_SESSION[self::KEY][] = ['type' => $type, 'message' => $message];
    }

    /** Return and clear all queued messages. */
    public static function pullAll(): array
    {
        $messages = $_SESSION[self::KEY] ?? [];
        unset($_SESSION[self::KEY]);
        return $messages;
    }

    /** Read (without clearing) a single named session value - used for redirects. */
    public static function pull(string $key): ?string
    {
        if (isset($_SESSION[$key])) {
            $value = (string) $_SESSION[$key];
            unset($_SESSION[$key]);
            return $value;
        }
        return null;
    }

    /** Store a value to read after a redirect. */
    public static function put(string $key, string $value): void
    {
        $_SESSION[$key] = $value;
    }

    /** Keep old form input after a failed validation, for one request. */
    public static function rememberInput(array $input): void
    {
        unset($input['password'], $input['password_confirm']);
        $_SESSION['_old_input'] = $input;
    }

    public static function oldInput(): array
    {
        $input = $_SESSION['_old_input'] ?? [];
        unset($_SESSION['_old_input']);
        return $input;
    }
}
