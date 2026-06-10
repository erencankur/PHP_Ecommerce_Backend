<?php

declare(strict_types=1);

namespace App\Domain\Repository;

interface ProductRepositoryInterface
{
    /**
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, pagination: array<string, int>}
     */
    public function listPublic(array $filters): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findPublicDetails(int $productId): ?array;

    /**
     * @param array<string, mixed> $filters
     * @return array{items: list<array<string, mixed>>, pagination: array<string, int>}
     */
    public function listForSeller(string $sellerId, array $filters): array;

    /**
     * @return array<string, mixed>|null
     */
    public function findForSeller(int $productId, string $sellerId): ?array;

    /**
     * @param array<string, mixed>        $product
     * @param list<array<string, mixed>> $images
     * @param list<array<string, mixed>> $attributes
     * @return array<string, mixed>
     */
    public function create(string $sellerId, array $product, array $images, array $attributes): array;

    /**
     * @param array<string, mixed>        $product
     * @param list<array<string, mixed>>|null $images
     * @param list<array<string, mixed>>|null $attributes
     * @return array<string, mixed>
     */
    public function update(int $productId, string $sellerId, array $product, ?array $images, ?array $attributes): array;

    /**
     * @param list<array<string, mixed>> $attributes
     * @return array<string, mixed>
     */
    public function replaceAttributeValues(int $productId, string $sellerId, array $attributes): array;

    /**
     * @param list<array<string, mixed>> $images
     * @return array<string, mixed>
     */
    public function addImages(int $productId, string $sellerId, array $images): array;

    public function softDelete(int $productId, string $sellerId): void;
}
