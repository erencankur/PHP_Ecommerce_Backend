<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repository;

use App\Domain\Entity\User;
use App\Domain\Repository\UserRepositoryInterface;
use App\Infrastructure\Persistence\Database;
use PDO;

/**
 * PDO-backed USERS repository. Every query uses bound parameters; no value is
 * ever concatenated into SQL.
 */
final class PdoUserRepository implements UserRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findById(string $id): ?User
    {
        return $this->findOneBy('user_id', $id);
    }

    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy('email', $email);
    }

    public function findByVerificationCode(string $code): ?User
    {
        return $this->findOneBy('verification_code', $code);
    }

    public function findByPasswordResetToken(string $token): ?User
    {
        return $this->findOneBy('password_reset_token', $token);
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT 1 FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute(['email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): User
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO users
                (user_id, first_name, last_name, email, password, phone, gender, role, verification_code, email_verified)
             VALUES
                (:user_id, :first_name, :last_name, :email, :password, :phone, :gender, :role, :verification_code, :email_verified)'
        );

        $stmt->execute([
            'user_id' => $data['user_id'],
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'phone' => $data['phone'] ?? null,
            'gender' => $data['gender'] ?? null,
            'role' => $data['role'] ?? 'customer',
            'verification_code' => $data['verification_code'] ?? null,
            'email_verified' => (int) ($data['email_verified'] ?? 0),
        ]);

        $user = $this->findById((string) $data['user_id']);
        \assert($user instanceof User);

        return $user;
    }

    public function markEmailVerified(string $id): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE users SET email_verified = 1, verification_code = NULL WHERE user_id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public function setPasswordResetToken(string $id, ?string $token): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE users SET password_reset_token = :token WHERE user_id = :id'
        );
        $stmt->execute(['token' => $token, 'id' => $id]);
    }

    public function updatePassword(string $id, string $passwordHash): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE users SET password = :password, password_reset_token = NULL WHERE user_id = :id'
        );
        $stmt->execute(['password' => $passwordHash, 'id' => $id]);
    }

    private function findOneBy(string $column, string $value): ?User
    {
        // $column is never user-supplied — only internal constant strings.
        $stmt = $this->pdo()->prepare(
            "SELECT * FROM users WHERE {$column} = :value AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute(['value' => $value]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): User
    {
        return new User(
            id: (string) $row['user_id'],
            firstName: (string) $row['first_name'],
            lastName: (string) $row['last_name'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password'],
            phone: $row['phone'] !== null ? (string) $row['phone'] : null,
            gender: $row['gender'] !== null ? (string) $row['gender'] : null,
            emailVerified: (bool) $row['email_verified'],
            verificationCode: $row['verification_code'] !== null ? (string) $row['verification_code'] : null,
            passwordResetToken: $row['password_reset_token'] !== null ? (string) $row['password_reset_token'] : null,
        );
    }

    private function pdo(): PDO
    {
        return $this->database->connection();
    }
}
