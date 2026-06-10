<?php

declare(strict_types=1);

use App\Infrastructure\Config\Config;
use App\Infrastructure\Persistence\Database;
use App\Infrastructure\Persistence\Migrator;
use Dotenv\Dotenv;

require_once __DIR__ . '/../vendor/autoload.php';

if (is_file(__DIR__ . '/../.env')) {
    Dotenv::createImmutable(__DIR__ . '/..')->safeLoad();
}

$config = Config::fromEnvironment();
$database = new Database($config);

$migrator = new Migrator($database->connection(), __DIR__ . '/migrations');

echo "Running migrations...\n";
$applied = $migrator->run();

if ($applied === []) {
    echo "Nothing to migrate. Schema is up to date.\n";
} else {
    foreach ($applied as $name) {
        echo "  ✔ {$name}\n";
    }
    echo count($applied) . " migration(s) applied.\n";
}
