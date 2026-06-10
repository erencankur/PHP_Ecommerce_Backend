<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Exception\AuthenticationException;
use App\Domain\Repository\AdminRepositoryInterface;
use App\Http\AuthenticatedPrincipal;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Auth\JwtService;

/**
 * Guards admin-only routes. A customer or legacy seller JWT is never accepted
 * for admin APIs, even when structurally valid.
 */
final class AdminAuthMiddleware implements MiddlewareInterface
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly AdminRepositoryInterface $admins,
    ) {
    }

    public function process(Request $request, callable $next): Response
    {
        $token = $request->bearerToken();
        if ($token === null) {
            throw new AuthenticationException('Authorization header is missing.');
        }

        $claims = $this->jwt->verify($token);
        if ($claims['sub'] === '' || $claims['type'] !== 'admin') {
            throw new AuthenticationException('Admin authentication is required.');
        }

        $admin = $this->admins->findById($claims['sub']);
        if ($admin === null || !$admin->isActive()) {
            throw new AuthenticationException('Admin authentication is required.');
        }

        $principal = new AuthenticatedPrincipal($admin->id, 'admin');

        return $next(
            $request
                ->withAttribute('principal', $principal)
                ->withAttribute('admin', $admin)
        );
    }
}
