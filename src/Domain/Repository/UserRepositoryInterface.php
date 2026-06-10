<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\User;

interface UserRepositoryInterface
{
    public function findById(string $id): ?User;

    public function findByEmail(string $email): ?User;

    public function findByVerificationCode(string $code): ?User;

    public function findByPasswordResetToken(string $token): ?User;

    public function emailExists(string $email): bool;

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): User;

    public function markEmailVerified(string $id): void;

    public function setPasswordResetToken(string $id, ?string $token): void;

    public function updatePassword(string $id, string $passwordHash): void;
}
