<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Auth\SellerAuthService;
use App\Domain\Exception\AuthenticationException;
use App\Domain\Exception\ConflictException;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Auth\PasswordHasher;
use App\Infrastructure\Config\Config;
use App\Infrastructure\Mail\NullMailer;
use App\Infrastructure\Persistence\Repository\PdoSellerRepository;
use App\Support\TokenGenerator;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabaseFactory;

final class SellerAuthServiceTest extends TestCase
{
    private SellerAuthService $service;
    private PdoSellerRepository $repository;

    protected function setUp(): void
    {
        $database = TestDatabaseFactory::create();
        $this->repository = new PdoSellerRepository($database);
        $config = new Config(['JWT_SECRET_KEY' => 'integration_test_secret_key_32_characters']);

        $this->service = new SellerAuthService(
            $this->repository,
            new PasswordHasher(PASSWORD_BCRYPT, ['cost' => 4]),
            new JwtService($config),
            new TokenGenerator(),
            new NullMailer(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'store_name' => 'Eren Store',
            'email' => 'store@example.com',
            'password' => 'StrongPass1',
            'official_name' => 'Eren Ltd',
        ];
    }

    public function testRegisterAndTokenIssued(): void
    {
        $result = $this->service->register($this->payload());

        self::assertNotEmpty($result['token']);
        self::assertSame('store@example.com', $result['seller']['email']);
    }

    public function testDuplicateEmailRejected(): void
    {
        $this->service->register($this->payload());

        $this->expectException(ConflictException::class);
        $this->service->register($this->payload());
    }

    public function testVerifyThenLogin(): void
    {
        $this->service->register($this->payload());
        $seller = $this->repository->findByEmail('store@example.com');
        self::assertNotNull($seller);

        $this->service->verifyEmail((string) $seller->verificationCode);
        $result = $this->service->login('store@example.com', 'StrongPass1');

        self::assertNotEmpty($result['token']);
        self::assertTrue($result['seller']['email_verified']);
    }

    public function testLoginBeforeVerificationFails(): void
    {
        $this->service->register($this->payload());

        $this->expectException(AuthenticationException::class);
        $this->service->login('store@example.com', 'StrongPass1');
    }
}
