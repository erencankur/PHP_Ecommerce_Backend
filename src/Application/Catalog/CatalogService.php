<?php

declare(strict_types=1);

namespace App\Application\Catalog;

use App\Domain\Exception\NotFoundException;
use App\Domain\Repository\CatalogRepositoryInterface;

final class CatalogService
{
    public function __construct(private readonly CatalogRepositoryInterface $catalog)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listCategories(?int $parentId = null): array
    {
        return $this->catalog->listCategories($parentId);
    }

    /**
     * @return array<string, mixed>
     */
    public function getCategory(int $categoryId): array
    {
        $category = $this->catalog->findCategory($categoryId);
        if ($category === null) {
            throw new NotFoundException('Kategori bulunamadı.');
        }

        return $category;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function attributesForCategory(int $categoryId, bool $includeInherited = true): array
    {
        if (!$this->catalog->categoryExists($categoryId)) {
            throw new NotFoundException('Kategori bulunamadı.');
        }

        return $this->catalog->attributesForCategory($categoryId, $includeInherited);
    }
}
