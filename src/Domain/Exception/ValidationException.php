<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Thrown when request input fails validation. Carries per-field errors.
 */
final class ValidationException extends DomainException
{
    /**
     * @param array<string, string> $errors
     */
    public function __construct(array $errors, string $message = 'Doğrulama hatası.')
    {
        parent::__construct($message, 422, $errors);
    }
}
