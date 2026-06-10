<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Config\Config;
use App\Infrastructure\RateLimit\RateLimiterInterface;

/**
 * Fixed-window rate limiter keyed by client IP + path. Applied selectively to
 * sensitive endpoints (login, registration, password reset) to slow brute
 * force and abuse. Adds standard X-RateLimit-* headers.
 */
final class RateLimitMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly RateLimiterInterface $limiter,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        if (!$this->config->bool('RATE_LIMIT_ENABLED', true)) {
            return $next($request);
        }

        $max = $this->config->int('RATE_LIMIT_MAX_REQUESTS', 60);
        $window = $this->config->int('RATE_LIMIT_WINDOW_SECONDS', 60);
        $key = $this->clientIp($request) . '|' . $request->path;

        $result = $this->limiter->hit($key, $max, $window);

        if (!$result->allowed) {
            return Response::error('Çok fazla istek gönderildi. Lütfen biraz bekleyin.', 429)
                ->withHeader('Retry-After', (string) $result->retryAfter)
                ->withHeader('X-RateLimit-Limit', (string) $max)
                ->withHeader('X-RateLimit-Remaining', '0');
        }

        return $next($request)
            ->withHeader('X-RateLimit-Limit', (string) $max)
            ->withHeader('X-RateLimit-Remaining', (string) $result->remaining);
    }

    private function clientIp(Request $request): string
    {
        // Trust the direct connection by default; X-Forwarded-For is only
        // meaningful behind a trusted proxy and is intentionally not trusted here.
        return $request->header('x-real-ip')
            ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
}
