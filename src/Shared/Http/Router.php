<?php

declare(strict_types=1);

namespace App\Shared\Http;

use App\Shared\Http\Response;
use App\Shared\Http\Exception\RouteNotFoundException;
use Closure;

final class Router {
    /** @var array<RequestMethod, array<Route>> */
    private array $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    /**
     * @param string|array<string> $path A path or an array of paths
     * @param array<callable> $middleware
     */
    public function get(string|array $path, array|callable $handler, array $middleware = []): void {
        if (!is_array($path))
            $path = [$path];

        foreach ($path as $p) {
            $this->routes['GET'][] = new Route(
                path: $p,
                handler: $handler,
                middleware: $middleware,
            );
        }
    }

    public function post(string $path, array|callable $handler, array $middleware = []): void {
        if (!is_array($path))
            $path = [$path];

        foreach ($path as $p) {
            $this->routes['POST'][] = new Route(
                path: $p,
                handler: $handler,
                middleware: $middleware,
            );
        }
    }

    public function dispatch(Request $request): void {
        try {
            $match = $this->match($request);
        } catch (RouteNotFoundException $e) {
            error_log('ERROR: '. $e->getMessage()); // TODO: use syslog instead
            Response::abort();
        }

        [$route, $params] = $match;

        foreach ($route->middleware as $middleware) {
            if ($middleware === null)
                continue;
            ($middleware)();
        }

        if (is_array($route->handler)) {
            [$class, $method] = $route->handler;
            $controller = new $class();

            $controller->{$method}($request, ...$params);
            return;
        }

        ($route->handler)();
    }

    /**
     * @return ?array{0: Route, 1: string[]> `null` if the route is not found.
     */
    public function match(Request $request): ?array {
        $routes = $this->routes[$request->method] ?? [];

        foreach ($routes as $route) {
            $params = $this->getParams($route->path, $request->path);

            if ($params === null)
                continue;

            return [$route, $params];
        }

        throw new RouteNotFoundException($request->method, $request->path);
    }

    private function getParams(string $routePath, string $requestPath): ?array {
        $routeParts = explode('/', trim($routePath, '/'));
        $requestParts = explode('/', trim($requestPath, '/'));

        if ($routePath === '/' && $requestPath === '/')
            return [];

        if (count($routeParts) !== count($requestParts))
            return null;

        $params = [];

        foreach ($routeParts as $index => $routePart) {
            $requestPart = $requestParts[$index];

            if (preg_match('/^\{(.+)\}$/', $routePart)) {
                $params[] = $requestPart;
                continue;
            }

            if ($routePart !== $requestPart) {
                return null;
            }
        }

        return $params;
    }
}

final class Route {
    /**
     * @param array<callable> $middleware A list of callable functions to be run as middleware.
     * @param array<array{0: string, 1: string}>|callable $handler In the form [[HandlerClass::class, 'methodName']]
     */
    public function __construct(
        public readonly string $path,
        public readonly array $middleware,
        public readonly array|Closure $handler,
    ) {}
}

