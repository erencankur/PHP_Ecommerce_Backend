<?php

declare(strict_types=1);

namespace App\Support;

use App\Domain\Exception\ValidationException;

/**
 * Minimal, dependency-free input validator.
 *
 * Supported rules (pipe-separated): required, string, email, numeric,
 * integer, boolean, min:N, max:N, in:a,b,c, same:field, confirmed.
 *
 * Throws a ValidationException with per-field messages on failure.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $rules
     */
    public function __construct(
        private readonly array $data,
        private readonly array $rules,
    ) {
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $rules
     * @return array<string, mixed> The validated subset of data.
     */
    public static function validate(array $data, array $rules): array
    {
        return (new self($data, $rules))->run();
    }

    /**
     * @return array<string, mixed>
     */
    public function run(): array
    {
        $validated = [];

        foreach ($this->rules as $field => $ruleString) {
            $rules = explode('|', $ruleString);
            $value = $this->data[$field] ?? null;
            $isRequired = in_array('required', $rules, true);
            $isPresent = $value !== null && $value !== '';

            if (!$isPresent) {
                if ($isRequired) {
                    $this->errors[$field] = ucfirst($field) . ' alanı zorunludur.';
                }
                continue;
            }

            foreach ($rules as $rule) {
                $this->applyRule($field, $value, $rule);
            }

            $validated[$field] = $value;
        }

        if ($this->errors !== []) {
            throw new ValidationException($this->errors);
        }

        return $validated;
    }

    private function applyRule(string $field, mixed $value, string $rule): void
    {
        [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

        switch ($name) {
            case 'string':
                if (!is_string($value)) {
                    $this->errors[$field] = ucfirst($field) . ' metin olmalıdır.';
                }
                break;
            case 'email':
                if (!filter_var((string) $value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field] = 'Geçersiz e-posta adresi.';
                }
                break;
            case 'numeric':
                if (!is_numeric($value)) {
                    $this->errors[$field] = ucfirst($field) . ' sayısal olmalıdır.';
                }
                break;
            case 'integer':
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->errors[$field] = ucfirst($field) . ' tam sayı olmalıdır.';
                }
                break;
            case 'min':
                if (mb_strlen((string) $value) < (int) $param) {
                    $this->errors[$field] = ucfirst($field) . " en az {$param} karakter olmalıdır.";
                }
                break;
            case 'max':
                if (mb_strlen((string) $value) > (int) $param) {
                    $this->errors[$field] = ucfirst($field) . " en fazla {$param} karakter olabilir.";
                }
                break;
            case 'in':
                $allowed = explode(',', (string) $param);
                if (!in_array((string) $value, $allowed, true)) {
                    $this->errors[$field] = ucfirst($field) . ' geçersiz bir değer içeriyor.';
                }
                break;
            case 'same':
                if (($this->data[$param] ?? null) !== $value) {
                    $this->errors[$field] = ucfirst($field) . ' alanları eşleşmiyor.';
                }
                break;
            case 'confirmed':
                if (($this->data[$field . '_confirmation'] ?? null) !== $value) {
                    $this->errors[$field] = ucfirst($field) . ' doğrulaması eşleşmiyor.';
                }
                break;
        }
    }
}
