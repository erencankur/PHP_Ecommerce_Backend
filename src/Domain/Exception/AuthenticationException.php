<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Thrown when credentials are invalid or a token is missing/expired.
 */
final class AuthenticationException extends DomainException
{
    public function __construct(string $message = 'Kimlik doğrulama başarısız.')
    {
        parent::__construct($message, 401);
    }
}
