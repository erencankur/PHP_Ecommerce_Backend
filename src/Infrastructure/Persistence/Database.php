<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Infrastructure\Config\Config;
use PDO;

/**
 * Lazily-constructed, shared PDO connection factory.
 *
 * All persistence goes through PDO with prepared statements — never
 * string interpolation — to eliminate SQL injection vectors.
 */
final class Database
{
    private ?PDO $pdo = null;

    public function __construct(private readonly Config $config)
    {
    }

    public function connection(): PDO
    {
        if ($this->pdo instanceof PDO) {
            return $this->pdo;
        }

        $driver = $this->config->string('DB_CONNECTION', 'mysql');
        $charset = $this->config->string('DB_CHARSET', 'utf8mb4');

        if ($driver === 'sqlite') {
            $dsn = 'sqlite:' . $this->config->string('DB_DATABASE', ':memory:');
            $this->pdo = new PDO($dsn, null, null, $this->options());

            return $this->pdo;
        }

        $dsn = sprintf(
            '%s:host=%s;port=%d;dbname=%s;charset=%s',
            $driver,
            $this->config->string('DB_HOST', '127.0.0.1'),
            $this->config->int('DB_PORT', 3306),
            $this->config->string('DB_DATABASE', $this->config->string('DB_NAME', 'ecommerce')),
            $charset,
        );

        $this->pdo = new PDO(
            $dsn,
            $this->config->string('DB_USERNAME', 'root'),
            $this->config->string('DB_PASSWORD', ''),
            $this->options(),
        );

        return $this->pdo;
    }

    /**
     * Inject a connection directly (used by tests with an in-memory SQLite DB).
     */
    public function setConnection(PDO $pdo): void
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array<int, mixed>
     */
    private function options(): array
    {
        return [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
        ];
    }
}
