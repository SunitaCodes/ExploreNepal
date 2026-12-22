<?php
/**
 * ExploreNepal - central configuration.
 *
 * Values are read from a ".env" file placed in the project root. If that file
 * is missing the XAMPP defaults below are used, so the app still runs on a
 * freshly installed XAMPP (user "root", empty password).
 */

declare(strict_types=1);

$rootPath = dirname(__DIR__, 2);
$envFile  = $rootPath . '/.env';

// ---------------------------------------------------------------------------
// Very small .env parser (KEY=VALUE per line, "#" starts a comment).
// ---------------------------------------------------------------------------
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$key, $value] = explode('=', $line, 2);
        $key   = trim($key);
        $value = trim($value);
        // strip optional surrounding quotes
        if (strlen($value) > 1 && ($value[0] === '"' || $value[0] === "'")) {
            $value = substr($value, 1, -1);
        }
        if ($key !== '' && getenv($key) === false) {
            putenv("$key=$value");
            $_ENV[$key] = $value;
        }
    }
}

/** Helper: read an environment value with a fallback. */
$env = static function (string $key, string $default = ''): string {
    $value = getenv($key);
    return ($value === false || $value === '') ? $default : (string) $value;
};

return [
    'app' => [
        'name'   => 'ExploreNepal',
        'url'    => rtrim($env('APP_URL', 'http://localhost/explorenepal'), '/'),
        'debug'  => filter_var($env('APP_DEBUG', 'true'), FILTER_VALIDATE_BOOLEAN),
        'root'   => $rootPath,
        'timezone' => 'Asia/Kathmandu',
    ],
    'db' => [
        'host'    => $env('DB_HOST', '127.0.0.1'),
        'port'    => $env('DB_PORT', '3306'),
        'name'    => $env('DB_NAME', 'explorenepal'),
        'user'    => $env('DB_USER', 'root'),
        'pass'    => $env('DB_PASS', ''),
        'charset' => 'utf8mb4',
    ],
    'recommendation' => [
        // Hybrid score = contentWeight * contentScore + collabWeight * collabScore
        'content_weight' => (float) $env('REC_CONTENT_WEIGHT', '0.6'),
        'collab_weight'  => (float) $env('REC_COLLAB_WEIGHT', '0.4'),
        // Minimum number of ratings a neighbour must share before being trusted.
        'min_neighbour_overlap' => 1,
        'top_n' => 9,
    ],
];
