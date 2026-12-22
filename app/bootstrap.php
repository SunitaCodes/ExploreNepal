<?php
/**
 * ExploreNepal - application bootstrap.
 *
 * Loads configuration, registers a PSR-4 style autoloader for app/classes and
 * app/controllers, starts a secure session and sets up error handling.
 */

declare(strict_types=1);

if (defined('EXPLORENEPAL_BOOTSTRAPPED')) {
    return;
}
define('EXPLORENEPAL_BOOTSTRAPPED', true);

define('APP_ROOT', dirname(__DIR__));
define('APP_PATH', APP_ROOT . '/app');

/** Global configuration array (also available through app_config()). */
$GLOBALS['__config'] = require APP_PATH . '/config/config.php';

/** Return the whole config or a single dotted key, e.g. app_config('db.host'). */
function app_config(?string $key = null, mixed $default = null): mixed
{
    $config = $GLOBALS['__config'];
    if ($key === null) {
        return $config;
    }
    foreach (explode('.', $key) as $segment) {
        if (!is_array($config) || !array_key_exists($segment, $config)) {
            return $default;
        }
        $config = $config[$segment];
    }
    return $config;
}

date_default_timezone_set(app_config('app.timezone', 'Asia/Kathmandu'));

// ---------------------------------------------------------------------------
// Autoloader: class "Foo\Bar" -> app/classes/... , plain "Database" -> classes
// ---------------------------------------------------------------------------
spl_autoload_register(static function (string $class): void {
    $class = ltrim($class, '\\');
    $relative = str_replace('\\', '/', $class);
    $paths = [
        APP_PATH . '/classes/' . $relative . '.php',
        APP_PATH . '/controllers/' . $relative . '.php',
        APP_PATH . '/classes/' . basename($relative) . '.php',
    ];
    foreach ($paths as $path) {
        if (is_file($path)) {
            require_once $path;
            return;
        }
    }
});

// ---------------------------------------------------------------------------
// Error handling / display
// ---------------------------------------------------------------------------
if (app_config('app.debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}

// ---------------------------------------------------------------------------
// Secure session
// ---------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $secure,
        'samesite' => 'Lax',
    ]);
    session_name('EXPLORENEPAL_SESSID');
    session_start();
}

require_once APP_PATH . '/helpers.php';
