<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Domain\Exception\AuthenticationException;
use App\Infrastructure\Config\Config;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Throwable;

/**
 * Issues and verifies stateless JSON Web Tokens (HS256).
 *
 * Tokens carry the subject id and an actor "type" (user|seller) so a single
 * AuthMiddleware can guard both audiences without server-side session state.
 */
final class JwtService
{
    private readonly string $secret;
    private readonly string $algorithm;
    private readonly int $ttl;
    private readonly string $issuer;

    public function __construct(Config $config)
    {
        $secret = $config->string('JWT_SECRET', $config->string('JWT_SECRET_KEY'));
        if (strlen($secret) < 32) {
            throw new \RuntimeException('JWT_SECRET must be at least 32 characters.');
        }

        $this->secret = $secret;
        $this->algorithm = $config->string('JWT_ALGORITHM', 'HS256');
        $this->ttl = $config->int('JWT_EXPIRE_TIME', 3600);
        $this->issuer = $config->string('JWT_ISSUER', 'ecommerce-api');
    }

    public function issue(string $subjectId, string $type, ?int $ttl = null): string
    {
        $issuedAt = time();
        $expire = $issuedAt + ($ttl ?? $this->ttl);

        $payload = [
            'iss' => $this->issuer,
            'iat' => $issuedAt,
            'nbf' => $issuedAt,
            'exp' => $expire,
            'sub' => $subjectId,
            'type' => $type,
        ];

        return JWT::encode($payload, $this->secret, $this->algorithm);
    }

    /**
     * @return array{sub: string, type: string, iat: int, exp: int}
     */
    public function verify(string $token): array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, $this->algorithm));
        } catch (Throwable $e) {
            throw new AuthenticationException('Geçersiz veya süresi dolmuş token.');
        }

        return [
            'sub' => (string) ($decoded->sub ?? ''),
            'type' => (string) ($decoded->type ?? ''),
            'iat' => (int) ($decoded->iat ?? 0),
            'exp' => (int) ($decoded->exp ?? 0),
        ];
    }

    public function ttl(): int
    {
        return $this->ttl;
    }
}
