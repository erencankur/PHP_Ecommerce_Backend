<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Auth\UserAuthService;
use App\Domain\Exception\AuthenticationException;
use App\Domain\Exception\ConflictException;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Auth\PasswordHasher;
use App\Infrastructure\Config\Config;
use App\Infrastructure\Mail\NullMailer;
use App\Infrastructure\Persistence\Repository\PdoUserRepository;
use App\Support\TokenGenerator;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabaseFactory;

final class UserAuthServiceTest extends TestCase
{
    private UserAuthService $service;
    private NullMailer $mailer;
    private PdoUserRepository $repository;

    protected function setUp(): void
    {
        $database = TestDatabaseFactory::create();
        $this->repository = new PdoUserRepository($database);
        $this->mailer = new NullMailer();

        $config = new Config(['JWT_SECRET_KEY' => 'integration_test_secret_key_32_characters']);

        $this->service = new UserAuthService(
            $this->repository,
            new PasswordHasher(PASSWORD_BCRYPT, ['cost' => 4]),
            new JwtService($config),
            new TokenGenerator(),
            $this->mailer,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'first_name' => 'Eren',
            'last_name' => 'Kur',
            'email' => 'eren@example.com',
            'password' => 'StrongPass1',
        ];
    }

    public function testRegisterPersistsUserAndSendsVerification(): void
    {
        $result = $this->service->register($this->validPayload());

        self::assertNotEmpty($result['token']);
        self::assertSame('eren@example.com', $result['user']['email']);
        self::assertFalse($result['user']['email_verified']);
        self::assertNotNull($this->mailer->lastMessage);
        self::assertSame('eren@example.com', $this->mailer->lastMessage['to']);
    }

    public function testDuplicateEmailIsRejected(): void
    {
        $this->service->register($this->validPayload());

        $this->expectException(ConflictException::class);
        $this->service->register($this->validPayload());
    }

    public function testLoginFailsBeforeVerification(): void
    {
        $this->service->register($this->validPayload());

        $this->expectException(AuthenticationException::class);
        $this->service->login('eren@example.com', 'StrongPass1');
    }

    public function testFullVerifyThenLoginFlow(): void
    {
        $this->service->register($this->validPayload());
        $user = $this->repository->findByEmail('eren@example.com');
        self::assertNotNull($user);

        $this->service->verifyEmail((string) $user->verificationCode);
        $result = $this->service->login('eren@example.com', 'StrongPass1');

        self::assertNotEmpty($result['token']);
        self::assertTrue($result['user']['email_verified']);
    }

    public function testLoginWithWrongPasswordFails(): void
    {
        $this->service->register($this->validPayload());
        $user = $this->repository->findByEmail('eren@example.com');
        self::assertNotNull($user);
        $this->service->verifyEmail((string) $user->verificationCode);

        $this->expectException(AuthenticationException::class);
        $this->service->login('eren@example.com', 'WrongPassword');
    }

    public function testPasswordResetFlow(): void
    {
        $this->service->register($this->validPayload());
        $user = $this->repository->findByEmail('eren@example.com');
        self::assertNotNull($user);
        $this->service->verifyEmail((string) $user->verificationCode);

        $this->service->requestPasswordReset('eren@example.com');
        $reloaded = $this->repository->findByEmail('eren@example.com');
        self::assertNotNull($reloaded);
        $token = $reloaded->passwordResetToken;
        self::assertNotNull($token);

        $this->service->resetPassword($token, 'BrandNewPass9');
        $result = $this->service->login('eren@example.com', 'BrandNewPass9');

        self::assertNotEmpty($result['token']);
    }

    public function testPasswordResetForUnknownEmailIsSilent(): void
    {
        $this->service->requestPasswordReset('nobody@example.com');
        self::assertNull($this->mailer->lastMessage);
    }
}
