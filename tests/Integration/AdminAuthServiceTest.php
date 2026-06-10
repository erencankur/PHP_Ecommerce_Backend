<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Auth\AdminAuthService;
use App\Domain\Exception\AuthenticationException;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Auth\PasswordHasher;
use App\Infrastructure\Config\Config;
use App\Infrastructure\Persistence\Repository\PdoAdminRepository;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabaseFactory;

final class AdminAuthServiceTest extends TestCase
{
    private PDO $pdo;
    private PdoAdminRepository $repository;
    private PasswordHasher $hasher;
    private AdminAuthService $service;

    protected function setUp(): void
    {
        $database = TestDatabaseFactory::create();
        $this->pdo = $database->connection();
        $this->repository = new PdoAdminRepository($database);
        $this->hasher = new PasswordHasher(PASSWORD_BCRYPT, ['cost' => 4]);

        $config = new Config(['JWT_SECRET' => 'admin_integration_secret_32_chars_long']);
        $this->service = new AdminAuthService(
            $this->repository,
            $this->hasher,
            new JwtService($config),
        );

        $this->seedRoleAndPermission();
    }

    public function testActiveAdminCanLoginAndReceivesAdminToken(): void
    {
        $this->createAdmin('admin-1', 'admin@example.com', 'Active Admin', 'active');

        $result = $this->service->login('ADMIN@example.com', 'StrongAdminPass1');

        self::assertNotEmpty($result['token']);
        self::assertSame('admin-1', $result['admin']['admin_id']);
        self::assertSame('admin', $result['admin']['role']['slug']);
        self::assertContains('admin.dashboard.view', $result['admin']['permissions']);
        self::assertNotNull($result['admin']['last_login_at']);
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->createAdmin('admin-1', 'admin@example.com', 'Active Admin', 'active');

        $this->expectException(AuthenticationException::class);
        $this->service->login('admin@example.com', 'WrongPassword');
    }

    public function testInactiveAdminIsRejected(): void
    {
        $this->createAdmin('admin-2', 'suspended@example.com', 'Suspended Admin', 'suspended');

        $this->expectException(AuthenticationException::class);
        $this->service->login('suspended@example.com', 'StrongAdminPass1');
    }

    private function seedRoleAndPermission(): void
    {
        $this->pdo->exec(
            "INSERT INTO roles (role_id, name, slug) VALUES (1, 'Admin', 'admin')"
        );
        $this->pdo->exec(
            "INSERT INTO permissions (permission_id, name, slug) VALUES (1, 'View Admin Dashboard', 'admin.dashboard.view')"
        );
        $this->pdo->exec(
            'INSERT INTO role_permissions (role_id, permission_id) VALUES (1, 1)'
        );
    }

    private function createAdmin(string $id, string $email, string $name, string $status): void
    {
        $this->repository->create([
            'admin_id' => $id,
            'role_id' => 1,
            'name' => $name,
            'email' => $email,
            'password' => $this->hasher->hash('StrongAdminPass1'),
            'status' => $status,
        ]);
    }
}
