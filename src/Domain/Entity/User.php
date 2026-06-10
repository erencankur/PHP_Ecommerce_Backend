<?php

declare(strict_types=1);

namespace App\Domain\Entity;

/**
 * USER aggregate. Immutable snapshot loaded from / persisted to storage.
 * The password hash is kept private and never serialised.
 */
final class User
{
    public function __construct(
        public readonly string $id,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        private readonly string $passwordHash,
        public readonly ?string $phone,
        public readonly ?string $gender,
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
            'user_id' => $this->id,
            'first_name' => $this->firstName,
            'last_name' => $this->lastName,
            'email' => $this->email,
            'phone' => $this->phone,
            'gender' => $this->gender,
            'email_verified' => $this->emailVerified,
        ];
    }
}
