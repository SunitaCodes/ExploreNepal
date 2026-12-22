<?php

/**
 * Csrf - synchroniser token protection for POST forms.
 *
 * Usage in a form:   <?= Csrf::field() ?>
 * Usage on submit:   Csrf::validateOrFail();
 */

declare(strict_types=1);

class Csrf
{
    private const KEY = '_csrf_token';

    /** Return (creating if needed) the current session token. */
    public static function token(): string
    {
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    /** Hidden input field to embed in a form. */
    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(self::token()) . '">';
    }

    /** Validate the submitted token. */
    public static function check(?string $token = null): bool
    {
        $token ??= $_POST['_csrf_token'] ?? '';
        if (!is_string($token) || $token === '' || empty($_SESSION[self::KEY])) {
            return false;
        }
        return hash_equals($_SESSION[self::KEY], $token);
    }

    /**
     * Verify the request token or redirect back with HTTP 419. Returns silently
     * on success so controllers can simply call it at the top of a POST branch.
     *
     * @param string $fallbackPage page to return to when the token is invalid
     */
    public static function validateOrFail(string $fallbackPage = 'home'): void
    {
        if (!self::check()) {
            http_response_code(419);
            Flash::error('Your session expired or the form token was invalid. Please try again.');
            redirect(page_url($fallbackPage));
        }
    }
}
