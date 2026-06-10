<?php

declare(strict_types=1);

namespace App\Http;

use App\Domain\Exception\NotFoundException;
use App\Http\Middleware\MiddlewareInterface;
use Psr\Container\ContainerInterface;

/**
 * Lightweight regex-free router with a middleware pipeline.
 *
 * Routes are matched by exact method + path. Controllers are resolved from the
 * DI container and invoked as [$controller, $action]. Global middleware wraps
 * every dispatch; per-route middleware can be appended.
 */
final class Router
{
    /** @var list<array{method: string, path: string, handler: array{0: class-string, 1: string}, middleware: list<class-string>, permission: string|null}> */
    private array $routes = [];

    /** @var list<class-string> */
    private array $globalMiddleware = [];

    public function __construct(private readonly ContainerInterface $container)
    {
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param list<class-string>                 $middleware
     */
    public function add(string $method, string $path, array $handler, array $middleware = [], ?string $permission = null): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $this->normalize($path),
            'handler' => $handler,
            'middleware' => $middleware,
            'permission' => $permission,
        ];
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param list<class-string>                 $middleware
     */
    public function get(string $path, array $handler, array $middleware = [], ?string $permission = null): void
    {
        $this->add('GET', $path, $handler, $middleware, $permission);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param list<class-string>                 $middleware
     */
    public function post(string $path, array $handler, array $middleware = [], ?string $permission = null): void
    {
        $this->add('POST', $path, $handler, $middleware, $permission);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param list<class-string>                 $middleware
     */
    public function put(string $path, array $handler, array $middleware = [], ?string $permission = null): void
    {
        $this->add('PUT', $path, $handler, $middleware, $permission);
    }

    /**
     * @param array{0: class-string, 1: string} $handler
     * @param list<class-string>                 $middleware
     */
    public function delete(string $path, array $handler, array $middleware = [], ?string $permission = null): void
    {
        $this->add('DELETE', $path, $handler, $middleware, $permission);
    }

    /**
     * @param class-string $middleware
     */
    public function addGlobalMiddleware(string $middleware): void
    {
        $this->globalMiddleware[] = $middleware;
    }

    public function dispatch(Request $request): Response
    {
        $path = $this->normalize($request->path);

        $route = null;
        $routeParams = [];
        foreach ($this->routes as $candidate) {
            if ($candidate['method'] !== $request->method) {
                continue;
            }

            $params = $this->matchPath($candidate['path'], $path);
            if ($params !== null) {
                $route = $candidate;
                $routeParams = $params;
                break;
            }
        }

        if ($route !== null) {
            $request = $request->withAttribute('route_params', $routeParams);
            if (is_string($route['permission']) && $route['permission'] !== '') {
                $request = $request->withAttribute('required_permission', $route['permission']);
            }
        }

        // Build the innermost handler: route action or 404.
        $core = function (Request $req) use ($route, $routeParams): Response {
            if ($route === null) {
                throw new NotFoundException('İstenen uç nokta bulunamadı.');
            }

            $req = $req->withAttribute('route_params', $routeParams);
            [$class, $action] = $route['handler'];
            $controller = $this->container->get($class);

            /** @var Response $response */
            $response = $controller->{$action}($req);

            return $response;
        };

        $middlewareStack = array_merge(
            $this->globalMiddleware,
            $route['middleware'] ?? [],
        );

        return $this->buildPipeline($middlewareStack, $core)($request);
    }

    /**
     * @param list<class-string>          $middleware
     * @param callable(Request): Response $core
     * @return callable(Request): Response
     */
    private function buildPipeline(array $middleware, callable $core): callable
    {
        $pipeline = $core;

        foreach (array_reverse($middleware) as $middlewareClass) {
            $next = $pipeline;
            $pipeline = function (Request $request) use ($middlewareClass, $next): Response {
                /** @var MiddlewareInterface $instance */
                $instance = $this->container->get($middlewareClass);

                return $instance->process($request, $next);
            };
        }

        return $pipeline;
    }

    private function normalize(string $path): string
    {
        return rtrim($path, '/') ?: '/';
    }

    /**
     * @return array<string, string>|null
     */
    private function matchPath(string $routePath, string $requestPath): ?array
    {
        if ($routePath === $requestPath) {
            return [];
        }

        $routeSegments = $this->segments($routePath);
        $requestSegments = $this->segments($requestPath);

        if (count($routeSegments) !== count($requestSegments)) {
            return null;
        }

        $params = [];
        foreach ($routeSegments as $index => $routeSegment) {
            $requestSegment = $requestSegments[$index];

            if (str_starts_with($routeSegment, '{') && str_ends_with($routeSegment, '}')) {
                $name = trim($routeSegment, '{}');
                if ($name === '') {
                    return null;
                }

                $params[$name] = urldecode($requestSegment);
                continue;
            }

            if ($routeSegment !== $requestSegment) {
                return null;
            }
        }

        return $params;
    }

    /**
     * @return list<string>
     */
    private function segments(string $path): array
    {
        $trimmed = trim($path, '/');
        if ($trimmed === '') {
            return [];
        }

        return explode('/', $trimmed);
    }
}
