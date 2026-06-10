<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repository;

use App\Domain\Exception\NotFoundException;
use App\Domain\Repository\ProductRepositoryInterface;
use App\Infrastructure\Persistence\Database;
use PDO;

final class PdoProductRepository implements ProductRepositoryInterface
{
    public function __construct(private readonly Database $database)
    {
    }

    public function listPublic(array $filters): array
    {
        [$where, $params] = $this->publicWhere($filters);

        return $this->paginateProducts(
            'FROM products p
             JOIN sellers s ON p.seller_id = s.seller_id
             LEFT JOIN categories c ON p.category_id = c.category_id
             ' . $where,
            $params,
            $filters,
        );
    }

    public function findPublicDetails(int $productId): ?array
    {
        $stmt = $this->pdo()->prepare(
            $this->baseProductSelect() . '
             FROM products p
             JOIN sellers s ON p.seller_id = s.seller_id
             LEFT JOIN categories c ON p.category_id = c.category_id
             WHERE p.product_id = :product_id
               AND p.deleted_at IS NULL
               AND s.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['product_id' => $productId]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->productDetails($row);
    }

    public function listForSeller(string $sellerId, array $filters): array
    {
        $filters['seller_id'] = $sellerId;
        [$where, $params] = $this->sellerWhere($filters);

        return $this->paginateProducts(
            'FROM products p
             JOIN sellers s ON p.seller_id = s.seller_id
             LEFT JOIN categories c ON p.category_id = c.category_id
             ' . $where,
            $params,
            $filters,
        );
    }

    public function findForSeller(int $productId, string $sellerId): ?array
    {
        $stmt = $this->pdo()->prepare(
            $this->baseProductSelect() . '
             FROM products p
             JOIN sellers s ON p.seller_id = s.seller_id
             LEFT JOIN categories c ON p.category_id = c.category_id
             WHERE p.product_id = :product_id
               AND p.seller_id = :seller_id
               AND p.deleted_at IS NULL
               AND s.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['product_id' => $productId, 'seller_id' => $sellerId]);
        $row = $stmt->fetch();

        return $row === false ? null : $this->productDetails($row);
    }

    public function create(string $sellerId, array $product, array $images, array $attributes): array
    {
        $pdo = $this->pdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO products
                    (name, description, original_price, discount_price, stock_quantity, category_id, seller_id)
                 VALUES
                    (:name, :description, :original_price, :discount_price, :stock_quantity, :category_id, :seller_id)'
            );
            $stmt->execute([
                'name' => $product['name'],
                'description' => $product['description'],
                'original_price' => $product['original_price'],
                'discount_price' => $product['discount_price'],
                'stock_quantity' => $product['stock_quantity'],
                'category_id' => $product['category_id'],
                'seller_id' => $sellerId,
            ]);

            $productId = (int) $pdo->lastInsertId();
            $this->insertImages($productId, $images);
            $this->insertAttributeValues($productId, $attributes);
            $this->initializeInventory($productId, (int) $product['stock_quantity']);

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $created = $this->findForSeller($productId, $sellerId);
        \assert(is_array($created));

        return $created;
    }

    public function update(int $productId, string $sellerId, array $product, ?array $images, ?array $attributes): array
    {
        if (!$this->ownedProductExists($productId, $sellerId)) {
            throw new NotFoundException('Ürün bulunamadı veya bu satıcıya ait değil.');
        }

        $pdo = $this->pdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'UPDATE products
                 SET name = :name,
                     description = :description,
                     original_price = :original_price,
                     discount_price = :discount_price,
                     stock_quantity = :stock_quantity,
                     category_id = :category_id,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE product_id = :product_id
                   AND seller_id = :seller_id
                   AND deleted_at IS NULL'
            );
            $stmt->execute([
                'name' => $product['name'],
                'description' => $product['description'],
                'original_price' => $product['original_price'],
                'discount_price' => $product['discount_price'],
                'stock_quantity' => $product['stock_quantity'],
                'category_id' => $product['category_id'],
                'product_id' => $productId,
                'seller_id' => $sellerId,
            ]);

            $this->syncInventory($productId, (int) $product['stock_quantity']);

            if ($images !== null) {
                $this->insertImages($productId, $images);
            }

            if ($attributes !== null) {
                $this->softDeleteAttributeValues($productId);
                $this->insertAttributeValues($productId, $attributes);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $updated = $this->findForSeller($productId, $sellerId);
        \assert(is_array($updated));

        return $updated;
    }

    public function replaceAttributeValues(int $productId, string $sellerId, array $attributes): array
    {
        if (!$this->ownedProductExists($productId, $sellerId)) {
            throw new NotFoundException('Ürün bulunamadı veya bu satıcıya ait değil.');
        }

        $pdo = $this->pdo();
        $pdo->beginTransaction();

        try {
            $this->softDeleteAttributeValues($productId);
            $this->insertAttributeValues($productId, $attributes);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        $updated = $this->findForSeller($productId, $sellerId);
        \assert(is_array($updated));

        return $updated;
    }

    public function addImages(int $productId, string $sellerId, array $images): array
    {
        if (!$this->ownedProductExists($productId, $sellerId)) {
            throw new NotFoundException('Ürün bulunamadı veya bu satıcıya ait değil.');
        }

        $this->insertImages($productId, $images);

        $updated = $this->findForSeller($productId, $sellerId);
        \assert(is_array($updated));

        return $updated;
    }

    public function softDelete(int $productId, string $sellerId): void
    {
        if (!$this->ownedProductExists($productId, $sellerId)) {
            throw new NotFoundException('Ürün bulunamadı veya bu satıcıya ait değil.');
        }

        $pdo = $this->pdo();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'UPDATE products
                 SET deleted_at = CURRENT_TIMESTAMP
                 WHERE product_id = :product_id AND seller_id = :seller_id AND deleted_at IS NULL'
            );
            $stmt->execute(['product_id' => $productId, 'seller_id' => $sellerId]);

            $this->softDeleteImages($productId);
            $this->softDeleteAttributeValues($productId);

            $stmt = $pdo->prepare(
                'UPDATE inventory
                 SET deleted_at = CURRENT_TIMESTAMP
                 WHERE product_id = :product_id AND deleted_at IS NULL'
            );
            $stmt->execute(['product_id' => $productId]);

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function publicWhere(array $filters): array
    {
        $clauses = ['WHERE p.deleted_at IS NULL', 's.deleted_at IS NULL'];
        $params = [];

        if (($filters['seller_id'] ?? null) !== null && (string) $filters['seller_id'] !== '') {
            $clauses[] = 'p.seller_id = :seller_id';
            $params['seller_id'] = (string) $filters['seller_id'];
        }

        if (($filters['category_id'] ?? null) !== null && (int) $filters['category_id'] > 0) {
            $clauses[] = 'p.category_id = :category_id';
            $params['category_id'] = (int) $filters['category_id'];
        }

        if (($filters['search'] ?? null) !== null && trim((string) $filters['search']) !== '') {
            $clauses[] = '(LOWER(p.name) LIKE :search OR LOWER(COALESCE(p.description, \'\')) LIKE :search)';
            $params['search'] = '%' . mb_strtolower(trim((string) $filters['search'])) . '%';
        }

        return [implode(' AND ', $clauses), $params];
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function sellerWhere(array $filters): array
    {
        [$where, $params] = $this->publicWhere($filters);
        $params['seller_id'] = (string) $filters['seller_id'];

        return [$where, $params];
    }

    /**
     * @param array<string, mixed> $params
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, pagination: array<string, int>}
     */
    private function paginateProducts(string $fromSql, array $params, array $filters): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = min(100, max(1, (int) ($filters['per_page'] ?? 20)));
        $offset = ($page - 1) * $perPage;

        $countStmt = $this->pdo()->prepare('SELECT COUNT(*) ' . $fromSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo()->prepare(
            $this->baseProductSelect() . ' ' . $fromSql . ' ' . $this->orderBy((string) ($filters['sort'] ?? 'newest')) .
            ' LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items' => array_map([$this, 'productListRow'], $stmt->fetchAll()),
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => (int) ceil($total / $perPage),
            ],
        ];
    }

    private function baseProductSelect(): string
    {
        return 'SELECT
            p.product_id,
            p.name,
            p.description,
            p.original_price,
            p.discount_price,
            p.stock_quantity,
            p.category_id,
            p.seller_id,
            p.created_at,
            p.updated_at,
            c.name AS category_name,
            s.store_name,
            s.rating AS seller_rating,
            (
                SELECT pi.url
                FROM product_images pi
                WHERE pi.product_id = p.product_id AND pi.deleted_at IS NULL
                ORDER BY pi.position ASC, pi.image_id ASC
                LIMIT 1
            ) AS primary_image_url';
    }

    private function orderBy(string $sort): string
    {
        return match ($sort) {
            'price_asc' => 'ORDER BY COALESCE(p.discount_price, p.original_price) ASC, p.product_id DESC',
            'price_desc' => 'ORDER BY COALESCE(p.discount_price, p.original_price) DESC, p.product_id DESC',
            'stock_asc' => 'ORDER BY p.stock_quantity ASC, p.product_id DESC',
            default => 'ORDER BY p.created_at DESC, p.product_id DESC',
        };
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function productListRow(array $row): array
    {
        $originalPrice = $this->money($row['original_price']);
        $discountPrice = $this->moneyOrNull($row['discount_price']);

        return [
            'product_id' => (int) $row['product_id'],
            'name' => (string) $row['name'],
            'description' => $row['description'] !== null ? (string) $row['description'] : null,
            'original_price' => $originalPrice,
            'discount_price' => $discountPrice,
            'effective_price' => $discountPrice ?? $originalPrice,
            'stock_quantity' => (int) $row['stock_quantity'],
            'category' => $row['category_id'] !== null ? [
                'category_id' => (int) $row['category_id'],
                'name' => $row['category_name'] !== null ? (string) $row['category_name'] : null,
            ] : null,
            'seller' => [
                'seller_id' => (string) $row['seller_id'],
                'store_name' => (string) $row['store_name'],
                'rating' => $this->money($row['seller_rating'] ?? 0),
            ],
            'primary_image_url' => $row['primary_image_url'] !== null ? (string) $row['primary_image_url'] : null,
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function productDetails(array $row): array
    {
        $product = $this->productListRow($row);
        $product['images'] = $this->imagesForProduct((int) $row['product_id']);
        $product['attributes'] = $this->attributeValuesForProduct((int) $row['product_id']);
        $product['reviews'] = $this->reviewsForProduct((int) $row['product_id']);
        $product['review_summary'] = $this->reviewSummaryForProduct((int) $row['product_id']);

        return $product;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function imagesForProduct(int $productId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT image_id, product_id, url, alt_text, position, created_at, updated_at
             FROM product_images
             WHERE product_id = :product_id AND deleted_at IS NULL
             ORDER BY position ASC, image_id ASC'
        );
        $stmt->execute(['product_id' => $productId]);

        return array_map(
            static fn (array $row): array => [
                'image_id' => (int) $row['image_id'],
                'product_id' => (int) $row['product_id'],
                'url' => (string) $row['url'],
                'alt_text' => $row['alt_text'] !== null ? (string) $row['alt_text'] : null,
                'position' => (int) $row['position'],
                'created_at' => $row['created_at'] ?? null,
                'updated_at' => $row['updated_at'] ?? null,
            ],
            $stmt->fetchAll(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function attributeValuesForProduct(int $productId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT
                pav.value_id,
                pav.product_id,
                pav.attribute_id,
                pav.value,
                ca.category_id,
                ca.name,
                ca.data_type,
                ca.is_required
             FROM product_attribute_values pav
             JOIN category_attributes ca ON pav.attribute_id = ca.attribute_id
             WHERE pav.product_id = :product_id
               AND pav.deleted_at IS NULL
               AND ca.deleted_at IS NULL
             ORDER BY ca.name ASC'
        );
        $stmt->execute(['product_id' => $productId]);

        return array_map(
            static fn (array $row): array => [
                'value_id' => (int) $row['value_id'],
                'product_id' => (int) $row['product_id'],
                'attribute_id' => (int) $row['attribute_id'],
                'category_id' => (int) $row['category_id'],
                'name' => (string) $row['name'],
                'data_type' => (string) $row['data_type'],
                'is_required' => (bool) $row['is_required'],
                'value' => $row['value'] !== null ? (string) $row['value'] : null,
            ],
            $stmt->fetchAll(),
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reviewsForProduct(int $productId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT r.review_id, r.product_id, r.user_id, r.rating, r.comment, r.created_at, r.updated_at,
                    u.first_name, u.last_name
             FROM reviews r
             JOIN users u ON r.user_id = u.user_id
             WHERE r.product_id = :product_id
               AND r.deleted_at IS NULL
               AND u.deleted_at IS NULL
             ORDER BY r.created_at DESC, r.review_id DESC'
        );
        $stmt->execute(['product_id' => $productId]);

        return array_map(
            static fn (array $row): array => [
                'review_id' => (int) $row['review_id'],
                'product_id' => (int) $row['product_id'],
                'user_id' => (string) $row['user_id'],
                'rating' => (int) $row['rating'],
                'comment' => $row['comment'] !== null ? (string) $row['comment'] : null,
                'reviewer_name' => trim((string) $row['first_name'] . ' ' . (string) $row['last_name']),
                'created_at' => $row['created_at'] ?? null,
                'updated_at' => $row['updated_at'] ?? null,
            ],
            $stmt->fetchAll(),
        );
    }

    /**
     * @return array{count: int, average_rating: ?string}
     */
    private function reviewSummaryForProduct(int $productId): array
    {
        $stmt = $this->pdo()->prepare(
            'SELECT COUNT(*) AS review_count, AVG(rating) AS average_rating
             FROM reviews
             WHERE product_id = :product_id AND deleted_at IS NULL'
        );
        $stmt->execute(['product_id' => $productId]);
        $row = $stmt->fetch() ?: ['review_count' => 0, 'average_rating' => null];

        return [
            'count' => (int) $row['review_count'],
            'average_rating' => $this->moneyOrNull($row['average_rating']),
        ];
    }

    /**
     * @param list<array<string, mixed>> $images
     */
    private function insertImages(int $productId, array $images): void
    {
        if ($images === []) {
            return;
        }

        $stmt = $this->pdo()->prepare(
            'INSERT INTO product_images (product_id, url, alt_text, position)
             VALUES (:product_id, :url, :alt_text, :position)'
        );

        foreach ($images as $index => $image) {
            $stmt->execute([
                'product_id' => $productId,
                'url' => $image['url'],
                'alt_text' => $image['alt_text'] ?? null,
                'position' => (int) ($image['position'] ?? $index),
            ]);
        }
    }

    /**
     * @param list<array<string, mixed>> $attributes
     */
    private function insertAttributeValues(int $productId, array $attributes): void
    {
        if ($attributes === []) {
            return;
        }

        $stmt = $this->pdo()->prepare(
            'INSERT INTO product_attribute_values (product_id, attribute_id, value)
             VALUES (:product_id, :attribute_id, :value)'
        );

        foreach ($attributes as $attribute) {
            $stmt->execute([
                'product_id' => $productId,
                'attribute_id' => (int) $attribute['attribute_id'],
                'value' => $attribute['value'],
            ]);
        }
    }

    private function initializeInventory(int $productId, int $quantity): void
    {
        $stmt = $this->pdo()->prepare(
            'INSERT INTO inventory (product_id, quantity_on_hand, reorder_level)
             VALUES (:product_id, :quantity_on_hand, 0)'
        );
        $stmt->execute(['product_id' => $productId, 'quantity_on_hand' => $quantity]);

        if ($quantity > 0) {
            $stmt = $this->pdo()->prepare(
                'INSERT INTO stock_movements (product_id, change_quantity, movement_type, reference)
                 VALUES (:product_id, :change_quantity, :movement_type, :reference)'
            );
            $stmt->execute([
                'product_id' => $productId,
                'change_quantity' => $quantity,
                'movement_type' => 'initial',
                'reference' => 'product_create',
            ]);
        }
    }

    private function syncInventory(int $productId, int $quantity): void
    {
        $stmt = $this->pdo()->prepare(
            'SELECT quantity_on_hand
             FROM inventory
             WHERE product_id = :product_id AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['product_id' => $productId]);
        $current = $stmt->fetchColumn();

        if ($current === false) {
            $this->initializeInventory($productId, $quantity);
            return;
        }

        $currentQuantity = (int) $current;
        $stmt = $this->pdo()->prepare(
            'UPDATE inventory
             SET quantity_on_hand = :quantity_on_hand, updated_at = CURRENT_TIMESTAMP
             WHERE product_id = :product_id AND deleted_at IS NULL'
        );
        $stmt->execute(['quantity_on_hand' => $quantity, 'product_id' => $productId]);

        $delta = $quantity - $currentQuantity;
        if ($delta !== 0) {
            $stmt = $this->pdo()->prepare(
                'INSERT INTO stock_movements (product_id, change_quantity, movement_type, reference)
                 VALUES (:product_id, :change_quantity, :movement_type, :reference)'
            );
            $stmt->execute([
                'product_id' => $productId,
                'change_quantity' => $delta,
                'movement_type' => 'adjustment',
                'reference' => 'product_update',
            ]);
        }
    }

    private function softDeleteImages(int $productId): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE product_images
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE product_id = :product_id AND deleted_at IS NULL'
        );
        $stmt->execute(['product_id' => $productId]);
    }

    private function softDeleteAttributeValues(int $productId): void
    {
        $stmt = $this->pdo()->prepare(
            'UPDATE product_attribute_values
             SET deleted_at = CURRENT_TIMESTAMP
             WHERE product_id = :product_id AND deleted_at IS NULL'
        );
        $stmt->execute(['product_id' => $productId]);
    }

    private function ownedProductExists(int $productId, string $sellerId): bool
    {
        $stmt = $this->pdo()->prepare(
            'SELECT 1
             FROM products
             WHERE product_id = :product_id
               AND seller_id = :seller_id
               AND deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['product_id' => $productId, 'seller_id' => $sellerId]);

        return $stmt->fetchColumn() !== false;
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function moneyOrNull(mixed $value): ?string
    {
        return $value === null ? null : $this->money($value);
    }

    private function pdo(): PDO
    {
        return $this->database->connection();
    }
}
