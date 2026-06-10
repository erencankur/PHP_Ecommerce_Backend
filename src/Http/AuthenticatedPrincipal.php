<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Identity of the authenticated principal, attached to the request by
 * AuthMiddleware and consumed by controllers/services.
 */
final class AuthenticatedPrincipal
{
    public function __construct(
        public readonly string $id,
        public readonly string $type,
    ) {
    }

    public function isUser(): bool
    {
        return $this->type === 'user';
    }

    public function isSeller(): bool
    {
        return $this->type === 'seller';
    }

    public function isAdmin(): bool
    {
        return $this->type === 'admin';
    }
}
