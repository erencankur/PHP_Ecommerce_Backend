<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Entity\Admin;

interface AdminRepositoryInterface
{
    public function findById(string $id): ?Admin;

    public function findByEmail(string $email): ?Admin;

    public function emailExists(string $email): bool;

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Admin;

    public function updateLastLoginAt(string $id): void;

    public function hasPermission(string $adminId, string $permission): bool;
}
