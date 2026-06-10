<?php

declare(strict_types=1);

namespace App\Domain\Repository;

interface CatalogRepositoryInterface
{
    /**
     * @return list<array<string, mixed>>
     */
    public function listCategories(?int $parentId = null): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findCategory(int $categoryId): ?array;

    public function categoryExists(int $categoryId): bool;

    /**
     * @return list<array<string, mixed>>
     */
    public function attributesForCategory(int $categoryId, bool $includeInherited = true): array;
}
