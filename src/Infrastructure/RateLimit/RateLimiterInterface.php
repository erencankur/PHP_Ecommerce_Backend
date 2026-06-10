<?php

declare(strict_types=1);

namespace App\Infrastructure\RateLimit;

interface RateLimiterInterface
{
    /**
     * Register a hit against the key and report whether it is allowed.
     */
    public function hit(string $key, int $maxAttempts, int $windowSeconds): RateLimitResult;
}
