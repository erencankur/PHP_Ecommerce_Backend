<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use PDO;

/**
 * Minimal forward-only migration runner.
 *
 * Executes *.sql files from a directory in lexical order, tracking applied
 * files in a `migrations` table so each runs at most once. Statements are
 * split on semicolons at line ends — sufficient for plain DDL (no stored
 * procedures/triggers in this schema).
 */
final class Migrator
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly string $migrationsPath,
    ) {
    }

    /**
     * @return list<string> Names of migrations applied during this run.
     */
    public function run(): array
    {
        $this->ensureMigrationsTable();
        $applied = $this->appliedMigrations();
        $usesTransaction = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql';

        $files = glob(rtrim($this->migrationsPath, '/') . '/*.sql') ?: [];
        sort($files);

        $justApplied = [];

        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $applied, true)) {
                continue;
            }

            $sql = file_get_contents($file);
            if ($sql === false || trim($sql) === '') {
                continue;
            }

            if ($usesTransaction) {
                $this->pdo->beginTransaction();
            }

            try {
                foreach ($this->splitStatements($sql) as $statement) {
                    $this->pdo->exec($statement);
                }

                $stmt = $this->pdo->prepare('INSERT INTO migrations (filename) VALUES (:filename)');
                $stmt->execute(['filename' => $name]);

                if ($usesTransaction && $this->pdo->inTransaction()) {
                    $this->pdo->commit();
                }
            } catch (\Throwable $e) {
                if ($usesTransaction && $this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                throw new \RuntimeException("Migration failed ({$name}): " . $e->getMessage(), 0, $e);
            }

            $justApplied[] = $name;
        }

        return $justApplied;
    }

    private function ensureMigrationsTable(): void
    {
        $driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $this->pdo->exec(
                'CREATE TABLE IF NOT EXISTS migrations (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    filename TEXT NOT NULL UNIQUE,
                    applied_at TEXT DEFAULT CURRENT_TIMESTAMP
                )'
            );

            return;
        }

        $this->pdo->exec(
            'CREATE TABLE IF NOT EXISTS migrations (
                id INT AUTO_INCREMENT PRIMARY KEY,
                filename VARCHAR(255) NOT NULL UNIQUE,
                applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )'
        );
    }

    /**
     * @return list<string>
     */
    private function appliedMigrations(): array
    {
        $statement = $this->pdo->query('SELECT filename FROM migrations');
        if ($statement === false) {
            return [];
        }

        $rows = $statement->fetchAll(PDO::FETCH_COLUMN) ?: [];

        return array_map('strval', $rows);
    }

    /**
     * @return list<string>
     */
    private function splitStatements(string $sql): array
    {
        $withoutBlockComments = preg_replace('#/\*.*?\*/#s', '', $sql);
        if (is_string($withoutBlockComments)) {
            $sql = $withoutBlockComments;
        }

        $lines = preg_split('/\R/', $sql) ?: [];
        $sql = implode("\n", array_filter(
            $lines,
            static function (string $line): bool {
                $trimmed = ltrim($line);

                return $trimmed !== '' && !str_starts_with($trimmed, '--') && !str_starts_with($trimmed, '#');
            },
        ));

        $statements = [];
        foreach (explode(';', $sql) as $chunk) {
            $trimmed = trim($chunk);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
        }

        return $statements;
    }
}
