<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Exception\AuthenticationException;
use App\Domain\Exception\ConflictException;
use App\Domain\Exception\NotFoundException;
use App\Domain\Repository\SellerRepositoryInterface;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Auth\PasswordHasher;
use App\Infrastructure\Mail\MailerInterface;
use App\Support\TokenGenerator;

/**
 * Seller-facing authentication use cases. Mirrors UserAuthService but operates
 * on the SELLERS aggregate and issues tokens with the "seller" actor type.
 */
final class SellerAuthService
{
    public function __construct(
        private readonly SellerRepositoryInterface $sellers,
        private readonly PasswordHasher $hasher,
        private readonly JwtService $jwt,
        private readonly TokenGenerator $tokens,
        private readonly MailerInterface $mailer,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     * @return array{token: string, seller: array<string, mixed>}
     */
    public function register(array $data): array
    {
        $email = strtolower(trim((string) $data['email']));

        if ($this->sellers->emailExists($email)) {
            throw new ConflictException('Bu e-posta adresi zaten kullanılıyor.');
        }

        $verificationCode = $this->tokens->numericCode();

        $seller = $this->sellers->create([
            'seller_id' => $this->tokens->id(),
            'store_name' => trim((string) $data['store_name']),
            'email' => $email,
            'password' => $this->hasher->hash((string) $data['password']),
            'description' => $data['description'] ?? null,
            'tax_number' => $data['tax_number'] ?? null,
            'official_name' => isset($data['official_name']) ? trim((string) $data['official_name']) : null,
            'support_line' => $data['support_line'] ?? null,
            'verification_code' => $verificationCode,
            'email_verified' => 0,
        ]);

        $this->mailer->send(
            $seller->email,
            $seller->storeName,
            'E-posta Doğrulama',
            sprintf('<p>Merhaba %s,</p><p>Doğrulama kodunuz: <strong>%s</strong></p>', htmlspecialchars($seller->storeName), $verificationCode),
        );

        $token = $this->jwt->issue($seller->id, 'seller');

        return ['token' => $token, 'seller' => $seller->toPublicArray()];
    }

    /**
     * @return array{token: string, seller: array<string, mixed>}
     */
    public function login(string $email, string $password): array
    {
        $seller = $this->sellers->findByEmail(strtolower(trim($email)));

        $hash = $seller?->passwordHash() ?? '$2y$12$invalidinvalidinvalidinvalidinvalidinvalidinv';
        $passwordOk = $this->hasher->verify($password, $hash);

        if ($seller === null || !$passwordOk) {
            throw new AuthenticationException('E-posta veya şifre hatalı.');
        }

        if (!$seller->emailVerified) {
            throw new AuthenticationException('Lütfen önce e-posta adresinizi doğrulayın.');
        }

        $token = $this->jwt->issue($seller->id, 'seller');

        return ['token' => $token, 'seller' => $seller->toPublicArray()];
    }

    public function verifyEmail(string $code): void
    {
        $seller = $this->sellers->findByVerificationCode($code);
        if ($seller === null) {
            throw new NotFoundException('Geçersiz doğrulama kodu.');
        }

        $this->sellers->markEmailVerified($seller->id);
    }

    public function requestPasswordReset(string $email): void
    {
        $seller = $this->sellers->findByEmail(strtolower(trim($email)));
        if ($seller === null) {
            return;
        }

        $token = $this->tokens->token();
        $this->sellers->setPasswordResetToken($seller->id, $token);

        $this->mailer->send(
            $seller->email,
            $seller->storeName,
            'Şifre Sıfırlama',
            sprintf('<p>Şifre sıfırlama kodunuz: <strong>%s</strong></p>', $token),
        );
    }

    public function resetPassword(string $token, string $newPassword): void
    {
        $seller = $this->sellers->findByPasswordResetToken($token);
        if ($seller === null) {
            throw new NotFoundException('Geçersiz veya süresi dolmuş sıfırlama kodu.');
        }

        $this->sellers->updatePassword($seller->id, $this->hasher->hash($newPassword));
    }
}
