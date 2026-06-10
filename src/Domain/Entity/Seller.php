<?php

declare(strict_types=1);

namespace App\Domain\Entity;

/**
 * SELLER aggregate. Immutable snapshot loaded from / persisted to storage.
 */
final class Seller
{
    public function __construct(
        public readonly string $id,
        public readonly string $storeName,
        public readonly string $email,
        private readonly string $passwordHash,
        public readonly ?string $description,
        public readonly ?string $taxNumber,
        public readonly ?string $officialName,
        public readonly ?string $supportLine,
        public readonly bool $emailVerified,
        public readonly ?string $verificationCode,
        public readonly ?string $passwordResetToken,
    ) {
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'seller_id' => $this->id,
            'store_name' => $this->storeName,
            'email' => $this->email,
            'description' => $this->description,
            'official_name' => $this->officialName,
            'support_line' => $this->supportLine,
            'email_verified' => $this->emailVerified,
        ];
    }
}
