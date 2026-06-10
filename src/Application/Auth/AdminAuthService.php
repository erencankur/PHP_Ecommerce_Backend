<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Exception\AuthenticationException;
use App\Domain\Repository\AdminRepositoryInterface;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Auth\PasswordHasher;

/**
 * Admin authentication use cases. Admins are separate actors from customers
 * and legacy sellers, and receive JWTs with the "admin" actor type.
 */
final class AdminAuthService
{
    public function __construct(
        private readonly AdminRepositoryInterface $admins,
        private readonly PasswordHasher $hasher,
        private readonly JwtService $jwt,
    ) {
    }

    /**
     * @return array{token: string, admin: array<string, mixed>}
     */
    public function login(string $email, string $password): array
    {
        $admin = $this->admins->findByEmail(strtolower(trim($email)));

        $hash = $admin?->passwordHash() ?? '$2y$12$invalidinvalidinvalidinvalidinvalidinvalidinv';
        $passwordOk = $this->hasher->verify($password, $hash);

        if ($admin === null || !$passwordOk) {
            throw new AuthenticationException('Email or password is incorrect.');
        }

        if (!$admin->isActive()) {
            throw new AuthenticationException('This admin account is not active.');
        }

        $this->admins->updateLastLoginAt($admin->id);
        $admin = $this->admins->findById($admin->id) ?? $admin;

        return [
            'token' => $this->jwt->issue($admin->id, 'admin'),
            'admin' => $admin->toPublicArray(),
        ];
    }
}
