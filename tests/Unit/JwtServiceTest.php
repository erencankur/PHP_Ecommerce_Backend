<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exception\AuthenticationException;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Config\Config;
use PHPUnit\Framework\TestCase;

final class JwtServiceTest extends TestCase
{
    private JwtService $jwt;

    protected function setUp(): void
    {
        $config = new Config([
            'JWT_SECRET_KEY' => 'unit_test_secret_key_at_least_32_chars_long',
            'JWT_EXPIRE_TIME' => '3600',
            'JWT_ALGORITHM' => 'HS256',
            'JWT_ISSUER' => 'test',
        ]);
        $this->jwt = new JwtService($config);
    }

    public function testIssueAndVerifyRoundTrip(): void
    {
        $token = $this->jwt->issue('abc123', 'user');
        $claims = $this->jwt->verify($token);

        self::assertSame('abc123', $claims['sub']);
        self::assertSame('user', $claims['type']);
        self::assertGreaterThan(time(), $claims['exp']);
    }

    public function testTamperedTokenIsRejected(): void
    {
        $token = $this->jwt->issue('abc123', 'seller');
        $tampered = $token . 'x';

        $this->expectException(AuthenticationException::class);
        $this->jwt->verify($tampered);
    }

    public function testExpiredTokenIsRejected(): void
    {
        $token = $this->jwt->issue('abc123', 'user', -10);

        $this->expectException(AuthenticationException::class);
        $this->jwt->verify($token);
    }

    public function testShortSecretIsRejected(): void
    {
        $this->expectException(\RuntimeException::class);
        new JwtService(new Config(['JWT_SECRET_KEY' => 'too-short']));
    }
}
