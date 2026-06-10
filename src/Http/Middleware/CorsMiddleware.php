<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Config\Config;

/**
 * Applies CORS headers based on configuration and short-circuits preflight
 * (OPTIONS) requests. The wildcard origin is only honoured when explicitly
 * configured (intended for development).
 */
final class CorsMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly Config $config)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $origin = $request->header('origin');
        $allowOrigin = $this->resolveOrigin($origin);

        $methods = implode(', ', $this->config->list('CORS_ALLOWED_METHODS') ?: ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS']);
        $headers = implode(', ', $this->config->list('CORS_ALLOWED_HEADERS') ?: ['Content-Type', 'Authorization']);

        if ($request->method === 'OPTIONS') {
            return $this->decorate(Response::success(null, 'OK', 204), $allowOrigin, $methods, $headers);
        }

        return $this->decorate($next($request), $allowOrigin, $methods, $headers);
    }

    private function resolveOrigin(?string $origin): string
    {
        $allowed = $this->config->list('CORS_ALLOWED_ORIGINS');

        if ($allowed === [] || in_array('*', $allowed, true)) {
            return $origin ?? '*';
        }

        if ($origin !== null && in_array($origin, $allowed, true)) {
            return $origin;
        }

        return $allowed[0];
    }

    private function decorate(Response $response, string $origin, string $methods, string $headers): Response
    {
        return $response
            ->withHeader('Access-Control-Allow-Origin', $origin)
            ->withHeader('Access-Control-Allow-Methods', $methods)
            ->withHeader('Access-Control-Allow-Headers', $headers)
            ->withHeader('Vary', 'Origin');
    }
}
