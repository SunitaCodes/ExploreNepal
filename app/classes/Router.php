<?php
/**
 * Router - maps the "page" query parameter to a controller method.
 *
 * The application uses a query-string front controller so that it works from
 * any sub-folder under htdocs without requiring mod_rewrite:
 *
 *     http://localhost/explorenepal/index.php?page=destinations
 */

declare(strict_types=1);

class Router
{
    /** @var array<string,array{0:string,1:string}> page => [controller, method] */
    private array $routes = [];

    private string $defaultPage = 'home';

    public function get(string $page, string $controller, string $method = 'index'): self
    {
        $this->routes[strtolower($page)] = [$controller, $method];
        return $this;
    }

    /** Register a POST-only route (same controller, different method). */
    public function post(string $page, string $controller, string $method): self
    {
        return $this->get($page, $controller, $method);
    }

    public function has(string $page): bool
    {
        return isset($this->routes[strtolower($page)]);
    }

    /** Resolve and execute the controller for the current request. */
    public function dispatch(?string $page = null): void
    {
        $page = strtolower(trim((string) ($page ?? $_GET['page'] ?? '')));
        if ($page === '') {
            $page = $this->defaultPage;
        }

        if (!isset($this->routes[$page])) {
            $this->notFound();
            return;
        }

        [$controllerClass, $method] = $this->routes[$page];

        if (!class_exists($controllerClass)) {
            $this->serverError("Controller {$controllerClass} not found.");
            return;
        }

        $controller = new $controllerClass();
        if (!method_exists($controller, $method)) {
            $this->serverError("Action {$controllerClass}::{$method}() not found.");
            return;
        }

        $controller->{$method}();
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::display('errors.404', ['pageTitle' => 'Page not found']);
    }

    private function serverError(string $message): void
    {
        http_response_code(500);
        View::display('errors.500', [
            'pageTitle' => 'Server error',
            'detail'    => app_config('app.debug') ? $message : null,
        ]);
    }
}
