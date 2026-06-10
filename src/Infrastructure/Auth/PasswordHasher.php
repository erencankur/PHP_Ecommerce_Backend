<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

/**
 * Wraps PHP's password hashing API. Centralising it lets us tune the
 * algorithm/cost in one place and rehash transparently when needed.
 */
final class PasswordHasher
{
    public function __construct(
        private readonly string $algo = PASSWORD_DEFAULT,
        /** @var array<string, int> */
        private readonly array $options = [],
    ) {
    }

    public function hash(string $plain): string
    {
        return password_hash($plain, $this->algo, $this->options);
    }

    public function verify(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public function needsRehash(string $hash): bool
    {
        return password_needs_rehash($hash, $this->algo, $this->options);
    }
}
