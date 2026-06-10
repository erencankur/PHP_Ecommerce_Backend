<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Exception\AuthenticationException;
use App\Domain\Exception\AuthorizationException;
use App\Domain\Repository\AdminRepositoryInterface;
use App\Http\AuthenticatedPrincipal;
use App\Http\Request;
use App\Http\Response;

/**
 * Checks a permission supplied by the router in the "required_permission"
 * request attribute. Routes without that attribute pass through unchanged.
 */
final class PermissionMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly AdminRepositoryInterface $admins)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $permission = $request->attribute('required_permission');
        if (!is_string($permission) || $permission === '') {
            return $next($request);
        }

        $principal = $request->attribute('principal');
        if (!$principal instanceof AuthenticatedPrincipal || !$principal->isAdmin()) {
            throw new AuthenticationException('Admin authentication is required.');
        }

        if (!$this->admins->hasPermission($principal->id, $permission)) {
            throw new AuthorizationException();
        }

        return $next($request);
    }
}
