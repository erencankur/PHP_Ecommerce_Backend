<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Cryptographically secure identifier and token generation.
 */
final class TokenGenerator
{
    /**
     * 16-char hex id matching the sample codebase's bin2hex(random_bytes(8)).
     */
    public function id(): string
    {
        return bin2hex(random_bytes(8));
    }

    /**
     * URL-safe high-entropy token for email verification / password reset.
     */
    public function token(int $bytes = 32): string
    {
        return bin2hex(random_bytes($bytes));
    }

    /**
     * Short numeric code for email verification (zero-padded).
     */
    public function numericCode(int $digits = 6): string
    {
        $max = (10 ** $digits) - 1;

        return str_pad((string) random_int(0, $max), $digits, '0', STR_PAD_LEFT);
    }
}
