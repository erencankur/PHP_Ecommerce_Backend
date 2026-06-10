<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repository;

use App\Domain\Repository\CatalogRepositoryInterface;
use App\Infrastructure\Persistence\Database;
use PDO;

final class PdoCatalogRepository implements CatalogRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function listCategories(?int $parentId = null): array
    {
        if ($parentId === null) {
            $stmt = $this->pdo()->query(
                'SELECT category_id, name, parent_id, created_at, updated_at
                 FROM categories
                 WHERE parent_id IS NULL AND deleted_at IS NULL
                 ORDER BY name ASC'
            );

            return $stmt === false ? [] : array_map([$this, 'categoryRow'], $stmt->fetchAll());
        }

        $stmt = $this->pdo()->prepare(
            'SELECT category_id, name, parent_id, created_at, updated_at
             FROM categories
             WHERE parent_id = :parent_id AND deleted_at IS NULL
             ORDER BY name ASC'
        );
        $stmt->execute(['parent_id' => $parentId]);

        return array_map([$this, 'categoryRow'], $stmt->fetchAll());
    }

    public function findCategory(int $categoryId): ?array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT category_id, name, parent_id, created_at, updated_at
             FROM categories
             WHERE category_id = :category_id AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['category_id' => $categoryId]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->categoryRow($row);
    }

    public function categoryExists(int $categoryId): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT 1 FROM categories WHERE category_id = :category_id AND deleted_at IS NULL LIMIT 1'
        );
        $stmt->execute(['category_id' => $categoryId]);

        return $stmt->fetchColumn() !== false;
    }

    public function attributesForCategory(int $categoryId, bool $includeInherited = true): array
    {
        $categoryIds = $includeInherited ? $this->categoryAncestry($categoryId) : [$categoryId];
        if ($categoryIds === []) {
            return [];
        }

        $placeholders = [];
        $params = [];
        foreach ($categoryIds as $index => $id) {
            $key = 'category_id_' . $index;
            $placeholders[] = ':' . $key;
            $params[$key] = $id;
        }

        $stmt = $this->pdo()->prepare(
            'SELECT attribute_id, category_id, name, data_type, is_required, created_at, updated_at
             FROM category_attributes
             WHERE category_id IN (' . implode(',', $placeholders) . ')
               AND deleted_at IS NULL
             ORDER BY name ASC'
        );
        $stmt->execute($params);

        $rank = array_flip(array_reverse($categoryIds));
        $attributes = array_map([$this, 'attributeRow'], $stmt->fetchAll());
        usort(
            $attributes,
            static function (array $left, array $right) use ($rank): int {
                $leftRank = $rank[(int) $left['category_id']] ?? 0;
                $rightRank = $rank[(int) $right['category_id']] ?? 0;

                return [$leftRank, (string) $left['name']] <=> [$rightRank, (string) $right['name']];
            }
        );

        return $attributes;
    }

    /**
     * @return list<int> Leaf category first, then parents.
     */
    private function categoryAncestry(int $categoryId): array
    {
        $ids = [];
        $seen = [];
        $current = $categoryId;

        while ($current > 0 && !isset($seen[$current])) {
            $seen[$current] = true;
            $stmt = $this->pdo()->prepare(
                'SELECT category_id, parent_id
                 FROM categories
                 WHERE category_id = :category_id AND deleted_at IS NULL
                 LIMIT 1'
            );
            $stmt->execute(['category_id' => $current]);
            $row = $stmt->fetch();

            if ($row === false) {
                break;
            }

            $ids[] = (int) $row['category_id'];
            $current = $row['parent_id'] !== null ? (int) $row['parent_id'] : 0;
        }

        return $ids;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function categoryRow(array $row): array
    {
        return [
            'category_id' => (int) $row['category_id'],
            'name' => (string) $row['name'],
            'parent_id' => $row['parent_id'] !== null ? (int) $row['parent_id'] : null,
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function attributeRow(array $row): array
    {
        return [
            'attribute_id' => (int) $row['attribute_id'],
            'category_id' => (int) $row['category_id'],
            'name' => (string) $row['name'],
            'data_type' => (string) $row['data_type'],
            'is_required' => (bool) $row['is_required'],
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    private function pdo(): PDO
    {
        return $this->database->connection();
    }
}
