<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Seller;

interface SellerRepositoryInterface
{
    public function findById(string $id): ?Seller;

    public function findByEmail(string $email): ?Seller;

    public function findByVerificationCode(string $code): ?Seller;

    public function findByPasswordResetToken(string $token): ?Seller;

    public function emailExists(string $email): bool;

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Seller;

    public function markEmailVerified(string $id): void;

    public function setPasswordResetToken(string $id, ?string $token): void;

    public function updatePassword(string $id, string $passwordHash): void;
}
