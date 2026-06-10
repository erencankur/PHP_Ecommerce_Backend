<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Application\Product\ProductService;
use App\Domain\Exception\ValidationException;
use App\Http\Request;
use App\Http\Response;

final class ProductController
{
    public function __construct(private readonly ProductService $products)
    {
    }

    public function list(Request $request): Response
    {
        return Response::success($this->products->listPublic([
            'page' => $request->query('page', 1),
            'per_page' => $request->query('per_page', 20),
            'sort' => $request->query('sort', 'newest'),
            'search' => $request->query('search'),
            'category_id' => $request->query('category_id'),
            'seller_id' => $request->query('seller_id'),
        ]));
    }

    public function show(Request $request): Response
    {
        $productId = $this->routePositiveInt($request, 'product_id');

        return Response::success([
            'product' => $this->products->getPublic($productId),
        ]);
    }

    private function routePositiveInt(Request $request, string $field): int
    {
        $value = $request->routeParam($field);
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value <= 0) {
            throw new ValidationException([$field => ucfirst($field) . ' geçerli bir tam sayı olmalıdır.']);
        }

        return (int) $value;
    }
}
