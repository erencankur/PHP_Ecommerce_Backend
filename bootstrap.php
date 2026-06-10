<?php

declare(strict_types=1);

use App\Http\Middleware\CorsMiddleware;
use App\Http\Middleware\ErrorHandlerMiddleware;
use App\Http\Router;
use App\Infrastructure\Config\Config;
use Dotenv\Dotenv;
use Psr\Container\ContainerInterface;

require_once __DIR__ . '/vendor/autoload.php';

/**
 * Application bootstrap. Loads environment, builds the DI container, registers
 * global middleware and routes, and returns a ready-to-dispatch Router.
 *
 * @return array{0: ContainerInterface, 1: Router}
 */
return (static function (): array {
    // Load .env if present (production may inject real env vars instead).
    if (is_file(__DIR__ . '/.env')) {
        Dotenv::createImmutable(__DIR__)->safeLoad();
    }

    $config = Config::fromEnvironment();

    // Fail fast on critical missing configuration.
    if (strlen($config->string('JWT_SECRET_KEY')) < 32) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Sunucu yapılandırması eksik: JWT_SECRET_KEY tanımlı değil.',
        ]);
        exit;
    }

    /** @var callable(Config): ContainerInterface $containerFactory */
    $containerFactory = require __DIR__ . '/config/container.php';
    $container = $containerFactory($config);

    $router = new Router($container);

    // Global middleware (outermost first): error boundary then CORS.
    $router->addGlobalMiddleware(ErrorHandlerMiddleware::class);
    $router->addGlobalMiddleware(CorsMiddleware::class);

    /** @var callable(Router): void $routes */
    $routes = require __DIR__ . '/config/routes.php';
    $routes($router);

    return [$container, $router];
})();
