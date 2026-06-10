<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repository;

use App\Domain\Entity\Admin;
use App\Domain\Repository\AdminRepositoryInterface;
use App\Infrastructure\Persistence\Database;
use PDO;

/**
 * PDO-backed ADMINS repository. Every query uses bound parameters; only
 * internal constant column names are interpolated.
 */
final class PdoAdminRepository implements AdminRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findById(string $id): ?Admin
    {
        return $this->findOneBy('a.admin_id', $id);
    }

    public function findByEmail(string $email): ?Admin
    {
        return $this->findOneBy('a.email', $email);
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT 1 FROM admins WHERE email = :email AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute(['email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): Admin
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO admins
                (admin_id, role_id, name, email, password, status)
             VALUES
                (:admin_id, :role_id, :name, :email, :password, :status)'
        );

        $stmt->execute([
            'admin_id' => $data['admin_id'],
            'role_id' => (int) $data['role_id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'status' => $data['status'] ?? 'active',
        ]);

        $admin = $this->findById((string) $data['admin_id']);
        \assert($admin instanceof Admin);

        return $admin;
    }

    public function updateLastLoginAt(string $id): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE admins SET last_login_at = CURRENT_TIMESTAMP WHERE admin_id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public function hasPermission(string $adminId, string $permission): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT 1
             FROM admins a
             INNER JOIN role_permissions rp ON rp.role_id = a.role_id
             INNER JOIN permissions p ON p.permission_id = rp.permission_id
             WHERE a.admin_id = :admin_id
               AND a.status = :status
               AND a.deleted_at IS NULL
               AND p.slug = :permission
             LIMIT 1'
        );
        $stmt->execute([
            'admin_id' => $adminId,
            'status' => 'active',
            'permission' => $permission,
        ]);

        return $stmt->fetchColumn() !== false;
    }

    private function findOneBy(string $column, string $value): ?Admin
    {
        $stmt = $this->pdo()->prepare(
            "SELECT
                a.admin_id,
                a.role_id,
                a.name,
                a.email,
                a.password,
                a.status,
                a.last_login_at,
                r.name AS role_name,
                r.slug AS role_slug
             FROM admins a
             INNER JOIN roles r ON r.role_id = a.role_id
             WHERE {$column} = :value AND a.deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->execute(['value' => $value]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Admin
    {
        return new Admin(
            id: (string) $row['admin_id'],
            roleId: (int) $row['role_id'],
            roleName: (string) $row['role_name'],
            roleSlug: (string) $row['role_slug'],
            name: (string) $row['name'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password'],
            status: (string) $row['status'],
            lastLoginAt: $row['last_login_at'] !== null ? (string) $row['last_login_at'] : null,
            permissions: $this->permissionsForRole((int) $row['role_id']),
        );
    }

    /**
     * @return list<string>
     */
    private function permissionsForRole(int $roleId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT p.slug
             FROM role_permissions rp
             INNER JOIN permissions p ON p.permission_id = rp.permission_id
             WHERE rp.role_id = :role_id
             ORDER BY p.slug'
        );
        $stmt->execute(['role_id' => $roleId]);
        $rows = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return array_values(array_map('strval', $rows));
    }

    private function pdo(): PDO
    {
        return $this->database->connection();
    }
}
