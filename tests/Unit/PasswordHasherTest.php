<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Infrastructure\Auth\PasswordHasher;
use PHPUnit\Framework\TestCase;

final class PasswordHasherTest extends TestCase
{
    private PasswordHasher $hasher;

    protected function setUp(): void
    {
        $this->hasher = new PasswordHasher(PASSWORD_BCRYPT, ['cost' => 4]);
    }

    public function testHashIsNotPlaintextAndVerifies(): void
    {
        $hash = $this->hasher->hash('Sup3rSecret!');

        self::assertNotSame('Sup3rSecret!', $hash);
        self::assertTrue($this->hasher->verify('Sup3rSecret!', $hash));
    }

    public function testWrongPasswordFails(): void
    {
        $hash = $this->hasher->hash('correct-horse');

        self::assertFalse($this->hasher->verify('wrong-horse', $hash));
    }

    public function testHashesAreSaltedAndUnique(): void
    {
        self::assertNotSame(
            $this->hasher->hash('same-password'),
            $this->hasher->hash('same-password'),
        );
    }
}
