<?php

declare(strict_types=1);

namespace App\Domain\Exception;

/**
 * Thrown when the authenticated principal lacks permission for an action.
 */
final class AuthorizationException extends DomainException
{
    public function __construct(string $message = 'Bu işlem için yetkiniz yok.')
    {
        parent::__construct($message, 403);
    }
}
