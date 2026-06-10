<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exception\AuthenticationException;
use App\Domain\Exception\AuthorizationException;
use App\Http\AuthenticatedPrincipal;
use App\Http\Middleware\AdminAuthMiddleware;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Request;
use App\Http\Response;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Auth\PasswordHasher;
use App\Infrastructure\Config\Config;
use App\Infrastructure\Persistence\Repository\PdoAdminRepository;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabaseFactory;

final class AdminMiddlewareTest extends TestCase
{
    private PdoAdminRepository $repository;
    private JwtService $jwt;

    protected function setUp(): void
    {
        $database = TestDatabaseFactory::create();
        $pdo = $database->connection();
        $this->repository = new PdoAdminRepository($database);
        $this->jwt = new JwtService(new Config(['JWT_SECRET' => 'middleware_secret_key_at_least_32_chars']));

        $this->seedAdmin($pdo);
    }

    public function testAdminAuthMiddlewareAttachesAdminPrincipal(): void
    {
        $token = $this->jwt->issue('admin-1', 'admin');
        $request = new Request('GET', '/api/admin/auth/me', headers: ['authorization' => 'Bearer ' . $token]);
        $middleware = new AdminAuthMiddleware($this->jwt, $this->repository);

        $response = $middleware->process($request, function (Request $handled): Response {
            $principal = $handled->attribute('principal');

            self::assertInstanceOf(AuthenticatedPrincipal::class, $principal);
            self::assertTrue($principal->isAdmin());
            self::assertNotNull($handled->attribute('admin'));

            return Response::success();
        });

        self::assertSame(200, $response->status());
    }

    public function testAdminAuthMiddlewareRejectsCustomerToken(): void
    {
        $token = $this->jwt->issue('user-1', 'user');
        $request = new Request('GET', '/api/admin/auth/me', headers: ['authorization' => 'Bearer ' . $token]);
        $middleware = new AdminAuthMiddleware($this->jwt, $this->repository);

        $this->expectException(AuthenticationException::class);
        $middleware->process($request, static fn (): Response => Response::success());
    }

    public function testPermissionMiddlewareAllowsGrantedPermission(): void
    {
        $request = (new Request('GET', '/api/admin/auth/me'))
            ->withAttribute('principal', new AuthenticatedPrincipal('admin-1', 'admin'))
            ->withAttribute('required_permission', 'admin.dashboard.view');

        $response = (new PermissionMiddleware($this->repository))->process(
            $request,
            static fn (): Response => Response::success(),
        );

        self::assertSame(200, $response->status());
    }

    public function testPermissionMiddlewareRejectsMissingPermission(): void
    {
        $request = (new Request('GET', '/api/admin/settings'))
            ->withAttribute('principal', new AuthenticatedPrincipal('admin-1', 'admin'))
            ->withAttribute('required_permission', 'settings.manage');

        $this->expectException(AuthorizationException::class);
        (new PermissionMiddleware($this->repository))->process(
            $request,
            static fn (): Response => Response::success(),
        );
    }

    private function seedAdmin(PDO $pdo): void
    {
        $hasher = new PasswordHasher(PASSWORD_BCRYPT, ['cost' => 4]);

        $pdo->exec("INSERT INTO roles (role_id, name, slug) VALUES (1, 'Admin', 'admin')");
        $pdo->exec("INSERT INTO permissions (permission_id, name, slug) VALUES (1, 'View Admin Dashboard', 'admin.dashboard.view')");
        $pdo->exec('INSERT INTO role_permissions (role_id, permission_id) VALUES (1, 1)');

        $this->repository->create([
            'admin_id' => 'admin-1',
            'role_id' => 1,
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => $hasher->hash('StrongAdminPass1'),
            'status' => 'active',
        ]);
    }
}
