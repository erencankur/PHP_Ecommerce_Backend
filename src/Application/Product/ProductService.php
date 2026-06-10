<?php

declare(strict_types=1);

namespace App\Application\Product;

use App\Domain\Exception\NotFoundException;
use App\Domain\Exception\ValidationException;
use App\Domain\Repository\CatalogRepositoryInterface;
use App\Domain\Repository\ProductRepositoryInterface;

final class ProductService
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly CatalogRepositoryInterface $catalog,
    ) {
    }

    /**
     * @param array<string, mixed> $query
     * @return array{items: list<array<string, mixed>>, pagination: array<string, int>}
     */
    public function listPublic(array $query): array
    {
        return $this->products->listPublic($this->filters($query));
    }

    /**
     * @return array<string, mixed>
     */
    public function getPublic(int $productId): array
    {
        $product = $this->products->findPublicDetails($productId);
        if ($product === null) {
            throw new NotFoundException('Ürün bulunamadı.');
        }

        return $product;
    }

    /**
     * @param array<string, mixed> $query
     * @return array{items: list<array<string, mixed>>, pagination: array<string, int>}
     */
    public function listForSeller(string $sellerId, array $query): array
    {
        return $this->products->listForSeller($sellerId, $this->filters($query));
    }

    /**
     * @return array<string, mixed>
     */
    public function getForSeller(int $productId, string $sellerId): array
    {
        $product = $this->products->findForSeller($productId, $sellerId);
        if ($product === null) {
            throw new NotFoundException('Ürün bulunamadı veya bu satıcıya ait değil.');
        }

        return $product;
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function createForSeller(string $sellerId, array $payload): array
    {
        $product = $this->productPayload($payload, null);
        $categoryId = (int) $product['category_id'];

        return $this->products->create(
            $sellerId,
            $product,
            $this->imagePayload($payload),
            $this->attributePayload($payload['attributes'] ?? [], $categoryId),
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function updateForSeller(int $productId, string $sellerId, array $payload): array
    {
        $existing = $this->getForSeller($productId, $sellerId);
        $product = $this->productPayload($payload, $existing);
        $categoryId = (int) $product['category_id'];

        return $this->products->update(
            $productId,
            $sellerId,
            $product,
            $this->payloadHasImages($payload) ? $this->imagePayload($payload) : null,
            array_key_exists('attributes', $payload) ? $this->attributePayload($payload['attributes'], $categoryId) : null,
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function replaceAttributesForSeller(int $productId, string $sellerId, array $payload): array
    {
        $existing = $this->getForSeller($productId, $sellerId);
        $categoryId = $this->categoryIdFromProduct($existing);

        return $this->products->replaceAttributeValues(
            $productId,
            $sellerId,
            $this->attributePayload($payload['attributes'] ?? [], $categoryId),
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function addImagesForSeller(int $productId, string $sellerId, array $payload): array
    {
        $this->getForSeller($productId, $sellerId);

        return $this->products->addImages($productId, $sellerId, $this->imagePayload($payload));
    }

    public function deleteForSeller(int $productId, string $sellerId): void
    {
        $this->products->softDelete($productId, $sellerId);
    }

    /**
     * @param array<string, mixed> $query
     * @return array<string, mixed>
     */
    private function filters(array $query): array
    {
        $filters = [
            'page' => max(1, (int) ($query['page'] ?? 1)),
            'per_page' => min(100, max(1, (int) ($query['per_page'] ?? 20))),
            'sort' => in_array((string) ($query['sort'] ?? 'newest'), ['newest', 'price_asc', 'price_desc', 'stock_asc'], true)
                ? (string) ($query['sort'] ?? 'newest')
                : 'newest',
        ];

        if (($query['category_id'] ?? null) !== null && (int) $query['category_id'] > 0) {
            $filters['category_id'] = (int) $query['category_id'];
        }

        if (($query['seller_id'] ?? null) !== null && (string) $query['seller_id'] !== '') {
            $filters['seller_id'] = (string) $query['seller_id'];
        }

        if (($query['search'] ?? null) !== null && trim((string) $query['search']) !== '') {
            $filters['search'] = trim((string) $query['search']);
        }

        return $filters;
    }

    /**
     * @param array<string, mixed>      $payload
     * @param array<string, mixed>|null $existing
     * @return array<string, mixed>
     */
    private function productPayload(array $payload, ?array $existing): array
    {
        $errors = [];

        $name = $this->stringField($payload, 'name', $existing['name'] ?? null, true, 255, $errors);
        $description = $this->stringField($payload, 'description', $existing['description'] ?? null, true, 5000, $errors);

        $originalPrice = $this->moneyField(
            $payload,
            'original_price',
            $existing['original_price'] ?? null,
            true,
            $errors,
        );
        $discountPrice = $this->moneyField(
            $payload,
            'discount_price',
            $existing['discount_price'] ?? null,
            false,
            $errors,
        );
        $stockQuantity = $this->integerField(
            $payload,
            'stock_quantity',
            $existing['stock_quantity'] ?? null,
            true,
            $errors,
        );
        $categoryId = $this->categoryField($payload, $existing, $errors);

        if ($originalPrice !== null && $discountPrice !== null && (float) $discountPrice > (float) $originalPrice) {
            $errors['discount_price'] = 'İndirimli fiyat orijinal fiyattan yüksek olamaz.';
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return [
            'name' => $name,
            'description' => $description,
            'original_price' => $originalPrice,
            'discount_price' => $discountPrice,
            'stock_quantity' => $stockQuantity,
            'category_id' => $categoryId,
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $errors
     */
    private function stringField(
        array $payload,
        string $field,
        mixed $fallback,
        bool $required,
        int $max,
        array &$errors,
    ): ?string {
        $value = array_key_exists($field, $payload) ? $payload[$field] : $fallback;

        if ($value === null || trim((string) $value) === '') {
            if ($required) {
                $errors[$field] = ucfirst($field) . ' alanı zorunludur.';
            }

            return null;
        }

        $string = trim((string) $value);
        if (mb_strlen($string) > $max) {
            $errors[$field] = ucfirst($field) . " en fazla {$max} karakter olabilir.";
        }

        return $string;
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $errors
     */
    private function moneyField(
        array $payload,
        string $field,
        mixed $fallback,
        bool $required,
        array &$errors,
    ): ?string {
        $value = array_key_exists($field, $payload) ? $payload[$field] : $fallback;

        if ($value === null || $value === '') {
            if ($required) {
                $errors[$field] = ucfirst($field) . ' alanı zorunludur.';
            }

            return null;
        }

        if (!is_numeric($value) || (float) $value < 0) {
            $errors[$field] = ucfirst($field) . ' sıfır veya daha büyük sayısal bir değer olmalıdır.';

            return null;
        }

        if ($required && (float) $value <= 0) {
            $errors[$field] = ucfirst($field) . ' sıfırdan büyük olmalıdır.';

            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }

    /**
     * @param array<string, mixed> $payload
     * @param array<string, string> $errors
     */
    private function integerField(
        array $payload,
        string $field,
        mixed $fallback,
        bool $required,
        array &$errors,
    ): ?int {
        $value = array_key_exists($field, $payload) ? $payload[$field] : $fallback;

        if ($value === null || $value === '') {
            if ($required) {
                $errors[$field] = ucfirst($field) . ' alanı zorunludur.';
            }

            return null;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 0) {
            $errors[$field] = ucfirst($field) . ' negatif olmayan tam sayı olmalıdır.';

            return null;
        }

        return (int) $value;
    }

    /**
     * @param array<string, mixed>      $payload
     * @param array<string, mixed>|null $existing
     * @param array<string, string>     $errors
     */
    private function categoryField(array $payload, ?array $existing, array &$errors): ?int
    {
        $fallback = $existing !== null ? $this->categoryIdFromProduct($existing) : null;
        $value = array_key_exists('category_id', $payload) ? $payload['category_id'] : $fallback;

        if ($value === null || $value === '') {
            $errors['category_id'] = 'Kategori alanı zorunludur.';

            return null;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value <= 0) {
            $errors['category_id'] = 'Kategori geçerli bir tam sayı olmalıdır.';

            return null;
        }

        $categoryId = (int) $value;
        if (!$this->catalog->categoryExists($categoryId)) {
            $errors['category_id'] = 'Kategori bulunamadı.';
        }

        return $categoryId;
    }

    /**
     * @param array<string, mixed> $product
     */
    private function categoryIdFromProduct(array $product): int
    {
        $category = $product['category'] ?? null;
        if (!is_array($category) || !isset($category['category_id'])) {
            throw new ValidationException(['category_id' => 'Ürünün kategorisi bulunamadı.']);
        }

        return (int) $category['category_id'];
    }

    /**
     * @param array<string, mixed> $payload
     * @return list<array<string, mixed>>
     */
    private function imagePayload(array $payload): array
    {
        $rawImages = [];
        if (array_key_exists('images', $payload)) {
            $rawImages = $payload['images'];
        }

        if (!is_array($rawImages)) {
            throw new ValidationException(['images' => 'Görseller liste olmalıdır.']);
        }

        if (array_key_exists('image_url', $payload) && trim((string) $payload['image_url']) !== '') {
            $rawImages[] = ['url' => $payload['image_url'], 'alt_text' => $payload['name'] ?? null];
        }

        $errors = [];
        $images = [];
        foreach ($rawImages as $index => $image) {
            if (is_string($image)) {
                $image = ['url' => $image];
            }

            if (!is_array($image)) {
                $errors["images.{$index}"] = 'Görsel metin URL veya nesne olmalıdır.';
                continue;
            }

            $url = trim((string) ($image['url'] ?? ''));
            if ($url === '' || mb_strlen($url) > 1024) {
                $errors["images.{$index}.url"] = 'Görsel URL alanı zorunludur ve 1024 karakteri aşamaz.';
                continue;
            }

            $altText = isset($image['alt_text']) && trim((string) $image['alt_text']) !== ''
                ? trim((string) $image['alt_text'])
                : null;
            if ($altText !== null && mb_strlen($altText) > 255) {
                $errors["images.{$index}.alt_text"] = 'Alternatif metin en fazla 255 karakter olabilir.';
            }

            $position = $image['position'] ?? $index;
            if (filter_var($position, FILTER_VALIDATE_INT) === false || (int) $position < 0) {
                $errors["images.{$index}.position"] = 'Görsel sırası negatif olmayan tam sayı olmalıdır.';
                continue;
            }

            $images[] = [
                'url' => $url,
                'alt_text' => $altText,
                'position' => (int) $position,
            ];
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $images;
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function payloadHasImages(array $payload): bool
    {
        return array_key_exists('images', $payload) || array_key_exists('image_url', $payload);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function attributePayload(mixed $input, int $categoryId): array
    {
        if (!is_array($input)) {
            throw new ValidationException(['attributes' => 'Özellikler liste veya anahtar/değer nesnesi olmalıdır.']);
        }

        $allowed = [];
        foreach ($this->catalog->attributesForCategory($categoryId, true) as $attribute) {
            $allowed[(int) $attribute['attribute_id']] = true;
        }

        $errors = [];
        $attributes = [];
        foreach ($input as $key => $raw) {
            if (is_array($raw)) {
                $attributeId = $raw['attribute_id'] ?? $key;
                $value = $raw['value'] ?? null;
            } else {
                $attributeId = $key;
                $value = $raw;
            }

            if (filter_var($attributeId, FILTER_VALIDATE_INT) === false || (int) $attributeId <= 0) {
                $errors['attributes.' . (string) $key] = 'Özellik ID geçerli bir tam sayı olmalıdır.';
                continue;
            }

            $attributeId = (int) $attributeId;
            if (!isset($allowed[$attributeId])) {
                $errors["attributes.{$attributeId}"] = 'Özellik seçilen kategoriye ait değil.';
                continue;
            }

            if ($value === null || trim((string) $value) === '') {
                continue;
            }

            $attributes[$attributeId] = [
                'attribute_id' => $attributeId,
                'value' => mb_substr(trim((string) $value), 0, 255),
            ];
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return array_values($attributes);
    }
}
