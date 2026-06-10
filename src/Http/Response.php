<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Immutable JSON response with a consistent envelope:
 *   { "success": bool, "message": string, "data": mixed, "errors": object }
 */
final class Response
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        private readonly int $status,
        private readonly mixed $payload,
        private array $headers = [],
    ) {
    }

    public static function success(mixed $data = null, string $message = 'İşlem başarılı.', int $status = 200): self
    {
        return new self($status, [
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    /**
     * @param array<string, string> $errors
     */
    public static function error(string $message, int $status = 400, array $errors = []): self
    {
        return new self($status, [
            'success' => false,
            'message' => $message,
            'errors' => (object) $errors,
        ]);
    }

    public function withHeader(string $name, string $value): self
    {
        $clone = clone $this;
        $clone->headers[$name] = $value;

        return $clone;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            header('Content-Type: application/json; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        echo json_encode($this->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function payload(): mixed
    {
        return $this->payload;
    }
}
