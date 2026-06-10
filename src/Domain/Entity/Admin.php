<?php

declare(strict_types=1);

namespace App\Domain\Entity;

/**
 * ADMIN aggregate. Password hash remains private and is never serialised.
 */
final class Admin
{
    /**
     * @param list<string> $permissions
     */
    public function __construct(
        public readonly string $id,
        public readonly int $roleId,
        public readonly string $roleName,
        public readonly string $roleSlug,
        public readonly string $name,
        public readonly string $email,
        private readonly string $passwordHash,
        public readonly string $status,
        public readonly ?string $lastLoginAt,
        public readonly array $permissions = [],
    ) {
    }

    public function passwordHash(): string
    {
        return $this->passwordHash;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->permissions, true);
    }

    /**
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'admin_id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'status' => $this->status,
            'role' => [
                'role_id' => $this->roleId,
                'name' => $this->roleName,
                'slug' => $this->roleSlug,
            ],
            'permissions' => $this->permissions,
            'last_login_at' => $this->lastLoginAt,
        ];
    }
}
