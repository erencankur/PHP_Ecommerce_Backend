<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Catalog\CatalogService;
use App\Application\Product\ProductService;
use App\Domain\Exception\NotFoundException;
use App\Infrastructure\Persistence\Database;
use App\Infrastructure\Persistence\Repository\PdoCatalogRepository;
use App\Infrastructure\Persistence\Repository\PdoProductRepository;
use PDO;
use PHPUnit\Framework\TestCase;
use Tests\Support\TestDatabaseFactory;

final class CatalogProductServiceTest extends TestCase
{
    private Database $database;
    private PDO $pdo;
    private CatalogService $catalog;
    private ProductService $products;

    protected function setUp(): void
    {
        $this->database = TestDatabaseFactory::create();
        $this->pdo = $this->database->connection();

        $catalogRepository = new PdoCatalogRepository($this->database);
        $this->catalog = new CatalogService($catalogRepository);
        $this->products = new ProductService(
            new PdoProductRepository($this->database),
            $catalogRepository,
        );

        $this->seedCatalog();
        $this->seedSellerAndUser();
    }

    public function testCategoryAttributesIncludeParentCategoryAttributes(): void
    {
        $attributes = $this->catalog->attributesForCategory(101, true);

        self::assertCount(2, $attributes);
        self::assertSame('Marka', $attributes[0]['name']);
        self::assertSame('Numara', $attributes[1]['name']);
    }

    public function testSellerCanCreateUpdateAndSoftDeleteProduct(): void
    {
        $product = $this->products->createForSeller('seller-1', [
            'name' => 'Trail Runner',
            'description' => 'Lightweight outdoor shoe',
            'original_price' => '1200',
            'discount_price' => '999.90',
            'stock_quantity' => 8,
            'category_id' => 101,
            'image_url' => 'uploads/trail-runner.jpg',
            'attributes' => [
                1 => 'SeaLand Gear',
                ['attribute_id' => 2, 'value' => '42'],
            ],
        ]);

        $productId = (int) $product['product_id'];

        self::assertSame('Trail Runner', $product['name']);
        self::assertSame('1200.00', $product['original_price']);
        self::assertSame('999.90', $product['effective_price']);
        self::assertCount(1, $product['images']);
        self::assertCount(2, $product['attributes']);
        self::assertSame(8, $this->inventoryQuantity($productId));

        $this->pdo->prepare(
            'INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (:product_id, :user_id, 5, :comment)'
        )->execute([
            'product_id' => $productId,
            'user_id' => 'user-1',
            'comment' => 'Great fit.',
        ]);

        $publicProduct = $this->products->getPublic($productId);
        self::assertSame('seller-1', $publicProduct['seller']['seller_id']);
        self::assertSame('5.00', $publicProduct['review_summary']['average_rating']);
        self::assertSame('Eren Kur', $publicProduct['reviews'][0]['reviewer_name']);

        $updated = $this->products->updateForSeller($productId, 'seller-1', [
            'stock_quantity' => 10,
            'discount_price' => null,
            'images' => [
                ['url' => 'uploads/trail-runner-side.jpg', 'alt_text' => 'Side view'],
            ],
            'attributes' => [
                2 => '43',
            ],
        ]);

        self::assertNull($updated['discount_price']);
        self::assertSame('1200.00', $updated['effective_price']);
        self::assertSame(10, $this->inventoryQuantity($productId));
        self::assertCount(2, $updated['images']);
        self::assertCount(1, $updated['attributes']);
        self::assertSame('43', $updated['attributes'][0]['value']);

        $this->products->deleteForSeller($productId, 'seller-1');

        $this->expectException(NotFoundException::class);
        $this->products->getPublic($productId);
    }

    public function testPublicListSupportsSearchAndCategoryFilter(): void
    {
        $this->products->createForSeller('seller-1', [
            'name' => 'Trail Runner',
            'description' => 'Outdoor shoe',
            'original_price' => 1200,
            'stock_quantity' => 3,
            'category_id' => 101,
        ]);
        $this->products->createForSeller('seller-1', [
            'name' => 'Desk Lamp',
            'description' => 'Home lighting',
            'original_price' => 250,
            'stock_quantity' => 5,
            'category_id' => 102,
        ]);

        $result = $this->products->listPublic([
            'search' => 'trail',
            'category_id' => 101,
            'page' => 1,
            'per_page' => 10,
        ]);

        self::assertSame(1, $result['pagination']['total']);
        self::assertSame('Trail Runner', $result['items'][0]['name']);
    }

    private function seedCatalog(): void
    {
        $this->pdo->exec(
            "INSERT INTO categories (category_id, name, parent_id) VALUES
                (100, 'Genel', NULL),
                (101, 'Spor Ayakkabı', 100),
                (102, 'Ev Aydınlatma', 100)"
        );

        $this->pdo->exec(
            "INSERT INTO category_attributes (attribute_id, category_id, name, data_type, is_required) VALUES
                (1, 100, 'Marka', 'string', 1),
                (2, 101, 'Numara', 'string', 0),
                (3, 102, 'Ampul Tipi', 'string', 0)"
        );
    }

    private function seedSellerAndUser(): void
    {
        $this->pdo->exec(
            "INSERT INTO sellers
                (seller_id, store_name, email, password, rating, email_verified)
             VALUES
                ('seller-1', 'SeaLand Store', 'seller@example.com', 'hash', 4.5, 1)"
        );

        $this->pdo->exec(
            "INSERT INTO users
                (user_id, first_name, last_name, email, password, email_verified)
             VALUES
                ('user-1', 'Eren', 'Kur', 'eren@example.com', 'hash', 1)"
        );
    }

    private function inventoryQuantity(int $productId): int
    {
        $stmt = $this->pdo->prepare(
            'SELECT quantity_on_hand FROM inventory WHERE product_id = :product_id AND deleted_at IS NULL'
        );
        $stmt->execute(['product_id' => $productId]);

        return (int) $stmt->fetchColumn();
    }
}
