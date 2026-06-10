<?php

declare(strict_types=1);

namespace App\Infrastructure\Config;

/**
 * Type-safe access to environment configuration.
 *
 * Values are read once from the environment ($_ENV / $_SERVER / getenv)
 * and cached. This avoids scattering raw getenv() calls across the codebase.
 */
final class Config
{
    /** @var array<string, mixed> */
    private array $items;

    /**
     * @param array<string, mixed> $items
     */
    public function __construct(array $items)
    {
        $this->items = $items;
    }

    /**
     * Build a Config instance from the process environment.
     */
    public static function fromEnvironment(): self
    {
        $env = array_merge(getenv() ?: [], $_ENV, $_SERVER);

        return new self($env);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->items[$key] ?? $default;

        return $value === '' ? $default : $value;
    }

    public function string(string $key, string $default = ''): string
    {
        $value = $this->get($key, $default);

        return is_scalar($value) ? (string) $value : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $value = $this->get($key, $default);

        return is_numeric($value) ? (int) $value : $default;
    }

    public function bool(string $key, bool $default = false): bool
    {
        $value = $this->get($key);

        if ($value === null) {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * @return list<string>
     */
    public function list(string $key, string $separator = ','): array
    {
        $value = $this->string($key);

        if ($value === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode($separator, $value))));
    }

    public function isProduction(): bool
    {
        return $this->string('APP_ENV', 'production') === 'production';
    }

    public function isDebug(): bool
    {
        return $this->bool('APP_DEBUG', false);
    }
}
