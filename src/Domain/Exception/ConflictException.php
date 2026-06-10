<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Thrown when an action conflicts with current state (e.g. duplicate email).
 */
final class ConflictException extends DomainException
{
    public function __construct(string $message = 'Kayıt zaten mevcut.')
    {
        parent::__construct($message, 409);
    }
}
