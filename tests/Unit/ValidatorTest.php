<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Exception\ValidationException;
use App\Support\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testPassesWithValidData(): void
    {
        $validated = Validator::validate(
            ['email' => 'a@b.com', 'password' => 'longenough'],
            ['email' => 'required|email', 'password' => 'required|min:8'],
        );

        self::assertSame('a@b.com', $validated['email']);
    }

    public function testThrowsOnMissingRequired(): void
    {
        try {
            Validator::validate([], ['email' => 'required|email']);
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('email', $e->errors());
            self::assertSame(422, $e->statusCode());
        }
    }

    public function testRejectsInvalidEmailAndShortPassword(): void
    {
        try {
            Validator::validate(
                ['email' => 'not-an-email', 'password' => 'short'],
                ['email' => 'required|email', 'password' => 'required|min:8'],
            );
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            self::assertArrayHasKey('email', $e->errors());
            self::assertArrayHasKey('password', $e->errors());
        }
    }

    public function testConfirmedRule(): void
    {
        $this->expectException(ValidationException::class);
        Validator::validate(
            ['password' => 'abcdefgh', 'password_confirmation' => 'different'],
            ['password' => 'required|confirmed'],
        );
    }
}
