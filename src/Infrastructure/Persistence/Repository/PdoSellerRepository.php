<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repository;

use App\Domain\Entity\Seller;
use App\Domain\Repository\SellerRepositoryInterface;
use App\Infrastructure\Persistence\Database;
use PDO;

/**
 * PDO-backed SELLERS repository. All queries are parameterised.
 */
final class PdoSellerRepository implements SellerRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function findById(string $id): ?Seller
    {
        return $this->findOneBy('seller_id', $id);
    }

    public function findByEmail(string $email): ?Seller
    {
        return $this->findOneBy('email', $email);
    }

    public function findByVerificationCode(string $code): ?Seller
    {
        return $this->findOneBy('verification_code', $code);
    }

    public function findByPasswordResetToken(string $token): ?Seller
    {
        return $this->findOneBy('password_reset_token', $token);
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT 1 FROM sellers WHERE email = :email AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute(['email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    public function create(array $data): Seller
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO sellers
                (seller_id, store_name, email, password, description, tax_number, official_name, support_line, verification_code, email_verified)
             VALUES
                (:seller_id, :store_name, :email, :password, :description, :tax_number, :official_name, :support_line, :verification_code, :email_verified)'
        );

        $stmt->execute([
            'seller_id' => $data['seller_id'],
            'store_name' => $data['store_name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'description' => $data['description'] ?? null,
            'tax_number' => $data['tax_number'] ?? null,
            'official_name' => $data['official_name'] ?? null,
            'support_line' => $data['support_line'] ?? null,
            'verification_code' => $data['verification_code'] ?? null,
            'email_verified' => (int) ($data['email_verified'] ?? 0),
        ]);

        $seller = $this->findById((string) $data['seller_id']);
        \assert($seller instanceof Seller);

        return $seller;
    }

    public function markEmailVerified(string $id): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE sellers SET email_verified = 1, verification_code = NULL WHERE seller_id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public function setPasswordResetToken(string $id, ?string $token): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE sellers SET password_reset_token = :token WHERE seller_id = :id'
        );
        $stmt->execute(['token' => $token, 'id' => $id]);
    }

    public function updatePassword(string $id, string $passwordHash): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE sellers SET password = :password, password_reset_token = NULL WHERE seller_id = :id'
        );
        $stmt->execute(['password' => $passwordHash, 'id' => $id]);
    }

    private function findOneBy(string $column, string $value): ?Seller
    {
        // $column is never user-supplied — only internal constant strings.
        $stmt = $this->pdo()->prepare(
            "SELECT * FROM sellers WHERE {$column} = :value AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute(['value' => $value]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Seller
    {
        return new Seller(
            id: (string) $row['seller_id'],
            storeName: (string) $row['store_name'],
            email: (string) $row['email'],
            passwordHash: (string) $row['password'],
            description: $row['description'] !== null ? (string) $row['description'] : null,
            taxNumber: $row['tax_number'] !== null ? (string) $row['tax_number'] : null,
            officialName: $row['official_name'] !== null ? (string) $row['official_name'] : null,
            supportLine: $row['support_line'] !== null ? (string) $row['support_line'] : null,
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
