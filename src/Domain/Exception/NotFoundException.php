<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Thrown when a requested resource does not exist.
 */
final class NotFoundException extends DomainException
{
    public function __construct(string $message = 'Kayıt bulunamadı.')
    {
        parent::__construct($message, 404);
    }
}
