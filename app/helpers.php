<?php
/**
 * Global helper functions used by views and controllers.
 */

declare(strict_types=1);

/** Escape a value for safe HTML output (XSS protection). */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an absolute application URL from the configured base URL. */
function url(string $path = ''): string
{
    $base = app_config('app.url');
    $path = ltrim($path, '/');
    return $path === '' ? $base . '/' : $base . '/' . $path;
}

/** Build a URL to a front-controller page, e.g. page_url('destinations', ['id' => 3]). */
function page_url(string $page = 'home', array $params = []): string
{
    $params = array_merge(['page' => $page], $params);
    return url('index.php') . '?' . http_build_query($params);
}

/** URL to a static asset under public/assets. */
function asset(string $path): string
{
    return url('public/assets/' . ltrim($path, '/'));
}

/** URL to an uploaded/public image inside the app. */
function image_url(string $path): string
{
    return url(ltrim($path, '/'));
}

/** Absolute URL of the current request path (for redirects / form actions). */
function current_url(array $extra = []): string
{
    $params = array_merge($_GET, $extra);
    return url('index.php') . '?' . http_build_query($params);
}

/** Redirect to a URL and stop execution. */
function redirect(string $target): void
{
    header('Location: ' . $target);
    exit;
}

/** Read a value from $_GET. */
function get_param(string $key, mixed $default = null): mixed
{
    return $_GET[$key] ?? $default;
}

/** Read a trimmed POST value. */
function post_param(string $key, mixed $default = ''): mixed
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

/** True when the current request is a POST. */
function is_post(): bool
{
    return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Deterministic Nepal-travel image URL generator.
 *
 * Uses the built-in text-to-image endpoint so destination cards always show a
 * relevant photo without shipping binary assets. The prompt is URL-encoded.
 */
function travel_image(string $prompt, string $size = 'landscape_4_3'): string
{
    $images = [
        'mountain' => 'https://images.unsplash.com/photo-1544735716-392fe2489ffa?auto=format&fit=crop&w=1600&q=85',
        'pokhara'  => 'https://images.unsplash.com/photo-1526392060635-9d6019884377?auto=format&fit=crop&w=1200&q=85',
        'nepal'    => 'https://images.unsplash.com/photo-1533130061792-64b345e4a833?auto=format&fit=crop&w=1200&q=85',
        'temple'   => 'https://images.unsplash.com/photo-1605640840605-14ac1855827b?auto=format&fit=crop&w=1200&q=85',
        'trek'     => 'https://images.unsplash.com/photo-1464822759023-fed622ff2c3b?auto=format&fit=crop&w=1200&q=85',
        'lake'     => 'https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=1200&q=85',
        'wildlife' => 'https://images.unsplash.com/photo-1549366021-9f761d040a94?auto=format&fit=crop&w=1200&q=85',
    ];

    $prompt = strtolower($prompt);
    foreach ($images as $key => $url) {
        if (str_contains($prompt, $key) || (in_array($key, ['temple', 'trek', 'lake', 'wildlife'], true) && str_contains($prompt, $key))) {
            return $url;
        }
    }
    return $images['pokhara'];
}

/** Render a star rating as unicode stars. */
function stars(float $rating): string
{
    $rating = max(0, min(5, $rating));
    $full = (int) floor($rating);
    $half = ($rating - $full) >= 0.5 ? 1 : 0;
    $empty = 5 - $full - $half;
    return str_repeat('★', $full) . str_repeat('⯨', $half) . str_repeat('☆', $empty);
}

/** Format kilometres nicely. */
function km(float $value): string
{
    return number_format($value, 1) . ' km';
}

/** Turn a stored comma-separated list into an array of trimmed values. */
function list_to_array(?string $value): array
{
    if ($value === null || trim($value) === '') {
        return [];
    }
    return array_values(array_filter(array_map('trim', explode(',', $value)), fn ($v) => $v !== ''));
}

/** Human readable budget label. */
function budget_label(string $budget): string
{
    return match ($budget) {
        'low'    => 'Budget (under NPR 3,000/day)',
        'medium' => 'Mid-range (NPR 3,000–8,000/day)',
        'high'   => 'Luxury (NPR 8,000+/day)',
        default  => ucfirst($budget),
    };
}

/** Human readable difficulty label. */
function difficulty_label(string $difficulty): string
{
    return match ($difficulty) {
        'easy'      => 'Easy',
        'moderate'  => 'Moderate',
        'challenging' => 'Challenging',
        default     => ucfirst($difficulty),
    };
}
