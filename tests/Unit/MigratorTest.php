<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Infrastructure\Persistence\Migrator;
use PDO;
use PHPUnit\Framework\TestCase;

final class MigratorTest extends TestCase
{
    private string $migrationDirectory;

    protected function setUp(): void
    {
        $this->migrationDirectory = sys_get_temp_dir() . '/ecommerce-migrations-' . bin2hex(random_bytes(8));
        mkdir($this->migrationDirectory, 0777, true);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->migrationDirectory . '/*.sql') ?: [] as $file) {
            unlink($file);
        }

        if (is_dir($this->migrationDirectory)) {
            rmdir($this->migrationDirectory);
        }
    }

    public function testRunsSqlFilesThatStartWithComments(): void
    {
        file_put_contents(
            $this->migrationDirectory . '/001_create_widgets.sql',
            <<<'SQL'
            -- Leading migration comment must not hide the first statement.
            CREATE TABLE widgets (
                widget_id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL
            );

            -- Later comments should be ignored too.
            INSERT INTO widgets (name) VALUES ('Primary widget');
            SQL,
        );

        $pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $applied = (new Migrator($pdo, $this->migrationDirectory))->run();

        self::assertSame(['001_create_widgets.sql'], $applied);
        self::assertSame('Primary widget', $pdo->query('SELECT name FROM widgets')->fetchColumn());
        self::assertSame('001_create_widgets.sql', $pdo->query('SELECT filename FROM migrations')->fetchColumn());
    }
}
