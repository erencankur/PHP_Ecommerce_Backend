<?php

declare(strict_types=1);

namespace App\Infrastructure\RateLimit;

/**
 * File-backed fixed-window rate limiter. Suitable for single-node deployments;
 * swap for a Redis-backed implementation when running multiple instances.
 *
 * Each key maps to a small JSON file recording the window start and hit count.
 * Access is serialised with an exclusive file lock to avoid race conditions.
 */
final class FileRateLimiter implements RateLimiterInterface
{
    public function __construct(private readonly string $storagePath)
    {
        if (!is_dir($this->storagePath)) {
            mkdir($this->storagePath, 0775, true);
        }
    }

    public function hit(string $key, int $maxAttempts, int $windowSeconds): RateLimitResult
    {
        $file = $this->storagePath . '/' . hash('sha256', $key) . '.json';
        $now = time();

        $handle = fopen($file, 'c+');
        if ($handle === false) {
            // Fail open rather than blocking legitimate traffic on I/O error.
            return new RateLimitResult(true, $maxAttempts - 1, 0);
        }

        try {
            flock($handle, LOCK_EX);
            $raw = stream_get_contents($handle) ?: '';
            /** @var array{start?: int, count?: int} $state */
            $state = json_decode($raw, true) ?: [];

            $start = $state['start'] ?? $now;
            $count = $state['count'] ?? 0;

            if ($now - $start >= $windowSeconds) {
                $start = $now;
                $count = 0;
            }

            $count++;
            $allowed = $count <= $maxAttempts;
            $remaining = max(0, $maxAttempts - $count);
            $retryAfter = $allowed ? 0 : ($start + $windowSeconds - $now);

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, json_encode(['start' => $start, 'count' => $count]));
            fflush($handle);

            return new RateLimitResult($allowed, $remaining, $retryAfter);
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }
}
