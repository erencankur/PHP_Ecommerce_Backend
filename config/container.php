<?php

declare(strict_types=1);

use App\Domain\Repository\AdminRepositoryInterface;
use App\Domain\Repository\SellerRepositoryInterface;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Domain\Repository\ProductRepositoryInterface;
use App\Domain\Repository\UserRepositoryInterface;
use App\Infrastructure\Auth\JwtService;
use App\Infrastructure\Auth\PasswordHasher;
use App\Infrastructure\Config\Config;
use App\Infrastructure\Mail\MailerInterface;
use App\Infrastructure\Mail\NullMailer;
use App\Infrastructure\Mail\PhpMailerMailer;
use App\Infrastructure\Persistence\Database;
use App\Infrastructure\Persistence\Repository\PdoCatalogRepository;
use App\Infrastructure\Persistence\Repository\PdoAdminRepository;
use App\Infrastructure\Persistence\Repository\PdoProductRepository;
use App\Infrastructure\Persistence\Repository\PdoSellerRepository;
use App\Infrastructure\Persistence\Repository\PdoUserRepository;
use App\Infrastructure\RateLimit\FileRateLimiter;
use App\Infrastructure\RateLimit\RateLimiterInterface;
use App\Support\TokenGenerator;
use DI\ContainerBuilder;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;
use Psr\Container\ContainerInterface;
use Psr\Log\LoggerInterface;

use function DI\autowire;
use function DI\get;

/**
 * Builds the PSR-11 dependency-injection container. Interfaces are bound to
 * concrete implementations here so the rest of the codebase depends only on
 * abstractions.
 */
return static function (Config $config): ContainerInterface {
    $builder = new ContainerBuilder();

    if ($config->isProduction()) {
        $builder->enableCompilation(__DIR__ . '/../storage/cache');
    }

    $builder->addDefinitions([
        Config::class => $config,

        // Logging
        LoggerInterface::class => static function (Config $config): LoggerInterface {
            $logger = new Logger($config->string('APP_NAME', 'app'));
            $logPath = __DIR__ . '/../storage/logs/app.log';
            $level = match (strtolower($config->string('LOG_LEVEL', 'debug'))) {
                'error' => Level::Error,
                'warning' => Level::Warning,
                'info' => Level::Info,
                default => Level::Debug,
            };
            $logger->pushHandler(new StreamHandler($logPath, $level));

            return $logger;
        },

        // Persistence
        Database::class => autowire(),
        AdminRepositoryInterface::class => autowire(PdoAdminRepository::class),
        UserRepositoryInterface::class => autowire(PdoUserRepository::class),
        SellerRepositoryInterface::class => autowire(PdoSellerRepository::class),
        CatalogRepositoryInterface::class => autowire(PdoCatalogRepository::class),
        ProductRepositoryInterface::class => autowire(PdoProductRepository::class),

        // Auth & security
        JwtService::class => autowire(),
        PasswordHasher::class => static fn (): PasswordHasher => new PasswordHasher(PASSWORD_BCRYPT, ['cost' => 12]),
        TokenGenerator::class => autowire(),

        // Rate limiting
        RateLimiterInterface::class => static fn (): RateLimiterInterface => new FileRateLimiter(__DIR__ . '/../storage/cache/ratelimit'),

        // Mail — real SMTP in production, no-op elsewhere unless configured.
        MailerInterface::class => static function (ContainerInterface $c) use ($config): MailerInterface {
            if ($config->string('MAIL_HOST') === '') {
                return new NullMailer();
            }

            return $c->get(PhpMailerMailer::class);
        },
    ]);

    return $builder->build();
};
