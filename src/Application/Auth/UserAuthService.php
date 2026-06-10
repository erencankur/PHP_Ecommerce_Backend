<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Exception\AuthenticationException;
use App\Domain\Exception\ConflictException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Repository\UserRepositoryInterface;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Auth\PasswordHasher;
use App\Infrastructure\Mail\MailerInterface;
use App\Support\TokenGenerator;

/**
 * User-facing authentication use cases: registration, login, email
 * verification and password reset. Pure application logic — HTTP concerns
 * live in the controller, persistence behind the repository interface.
 */
final class UserAuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly PasswordHasher $hasher,
        private readonly JwtService $jwt,
        private readonly TokenGenerator $tokens,
        private readonly MailerInterface $mailer,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return array{token: string, user: array<string, mixed>}
     */
    public function register(array $data): array
    {
        $email = strtolower(trim((string) $data['email']));

        if ($this->users->emailExists($email)) {
            throw new ConflictException('Bu e-posta adresi zaten kullanılıyor.');
        }

        $verificationCode = $this->tokens->numericCode();

        $user = $this->users->create([
            'user_id' => $this->tokens->id(),
            'first_name' => trim((string) $data['first_name']),
            'last_name' => trim((string) $data['last_name']),
            'email' => $email,
            'password' => $this->hasher->hash((string) $data['password']),
            'phone' => isset($data['phone']) ? trim((string) $data['phone']) : null,
            'gender' => $data['gender'] ?? null,
            'role' => 'customer',
            'verification_code' => $verificationCode,
            'email_verified' => 0,
        ]);

        $this->mailer->send(
            $user->email,
            $user->firstName,
            'E-posta Doğrulama',
            sprintf('<p>Merhaba %s,</p><p>Doğrulama kodunuz: <strong>%s</strong></p>', htmlspecialchars($user->firstName), $verificationCode),
        );

        $token = $this->jwt->issue($user->id, 'user');

        return ['token' => $token, 'user' => $user->toPublicArray()];
    }

    /**
     * @return array{token: string, user: array<string, mixed>}
     */
    public function login(string $email, string $password): array
    {
        $user = $this->users->findByEmail(strtolower(trim($email)));

        // Constant-ish behaviour: always run verify to reduce user enumeration
        // timing differences, then fail with a single generic message.
        $hash = $user?->passwordHash() ?? '$2y$12$invalidinvalidinvalidinvalidinvalidinvalidinv';
        $passwordOk = $this->hasher->verify($password, $hash);

        if ($user === null || !$passwordOk) {
            throw new AuthenticationException('E-posta veya şifre hatalı.');
        }

        if (!$user->emailVerified) {
            throw new AuthenticationException('Lütfen önce e-posta adresinizi doğrulayın.');
        }

        $token = $this->jwt->issue($user->id, 'user');

        return ['token' => $token, 'user' => $user->toPublicArray()];
    }

    public function verifyEmail(string $code): void
    {
        $user = $this->users->findByVerificationCode($code);
        if ($user === null) {
            throw new NotFoundException('Geçersiz doğrulama kodu.');
        }

        $this->users->markEmailVerified($user->id);
    }

    /**
     * Always returns silently to avoid disclosing whether an email is registered.
     */
    public function requestPasswordReset(string $email): void
    {
        $user = $this->users->findByEmail(strtolower(trim($email)));
        if ($user === null) {
            return;
        }

        $token = $this->tokens->token();
        $this->users->setPasswordResetToken($user->id, $token);

        $this->mailer->send(
            $user->email,
            $user->firstName,
            'Şifre Sıfırlama',
            sprintf('<p>Şifre sıfırlama kodunuz: <strong>%s</strong></p>', $token),
        );
    }

    public function resetPassword(string $token, string $newPassword): void
    {
        $user = $this->users->findByPasswordResetToken($token);
        if ($user === null) {
            throw new NotFoundException('Geçersiz veya süresi dolmuş sıfırlama kodu.');
        }

        $this->users->updatePassword($user->id, $this->hasher->hash($newPassword));
    }
}
