<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Exception\AuthenticationException;
use App\Http\AuthenticatedPrincipal;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Auth\JwtService;

/**
 * Guards protected routes. Validates the Bearer JWT, then attaches an
 * AuthenticatedPrincipal to the request under the "principal" attribute.
 */
final class AuthMiddleware implements MiddlewareInterface
{
    public function __construct(private readonly JwtService $jwt)
    {
    }

    public function process(Request $request, callable $next): Response
    {
        $token = $request->bearerToken();
        if ($token === null) {
            throw new AuthenticationException('Yetkilendirme başlığı eksik.');
        }

        $claims = $this->jwt->verify($token);
        if ($claims['sub'] === '' || $claims['type'] === '') {
            throw new AuthenticationException('Geçersiz token içeriği.');
        }

        $principal = new AuthenticatedPrincipal($claims['sub'], $claims['type']);

        return $next($request->withAttribute('principal', $principal));
    }
}
