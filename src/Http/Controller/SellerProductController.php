<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Application\Product\ProductService;
use App\Domain\Exception\AuthorizationException;
use App\Domain\Exception\ValidationException;
use App\Http\AuthenticatedPrincipal;
use App\Http\Request;
use App\Http\Response;

final class SellerProductController
{
    public function __construct(private readonly ProductService $products)
    {
    }

    public function list(Request $request): Response
    {
        $sellerId = $this->sellerId($request);

        return Response::success($this->products->listForSeller($sellerId, [
            'page' => $request->query('page', 1),
            'per_page' => $request->query('per_page', 20),
            'sort' => $request->query('sort', 'newest'),
            'search' => $request->query('search'),
            'category_id' => $request->query('category_id'),
        ]));
    }

    public function show(Request $request): Response
    {
        $sellerId = $this->sellerId($request);
        $productId = $this->routePositiveInt($request, 'product_id');

        return Response::success([
            'product' => $this->products->getForSeller($productId, $sellerId),
        ]);
    }

    public function create(Request $request): Response
    {
        $sellerId = $this->sellerId($request);

        return Response::success([
            'product' => $this->products->createForSeller($sellerId, $request->all()),
        ], 'Ürün oluşturuldu.', 201);
    }

    public function update(Request $request): Response
    {
        $sellerId = $this->sellerId($request);
        $productId = $this->routePositiveInt($request, 'product_id');

        return Response::success([
            'product' => $this->products->updateForSeller($productId, $sellerId, $request->all()),
        ], 'Ürün güncellendi.');
    }

    public function replaceAttributes(Request $request): Response
    {
        $sellerId = $this->sellerId($request);
        $productId = $this->routePositiveInt($request, 'product_id');

        return Response::success([
            'product' => $this->products->replaceAttributesForSeller($productId, $sellerId, $request->all()),
        ], 'Ürün özellikleri güncellendi.');
    }

    public function addImages(Request $request): Response
    {
        $sellerId = $this->sellerId($request);
        $productId = $this->routePositiveInt($request, 'product_id');

        return Response::success([
            'product' => $this->products->addImagesForSeller($productId, $sellerId, $request->all()),
        ], 'Ürün görselleri eklendi.', 201);
    }

    public function delete(Request $request): Response
    {
        $sellerId = $this->sellerId($request);
        $productId = $this->routePositiveInt($request, 'product_id');

        $this->products->deleteForSeller($productId, $sellerId);

        return Response::success(null, 'Ürün silindi.');
    }

    private function sellerId(Request $request): string
    {
        $principal = $request->attribute('principal');
        if (!$principal instanceof AuthenticatedPrincipal || !$principal->isSeller()) {
            throw new AuthorizationException('Bu işlem için satıcı hesabı gerekir.');
        }

        return $principal->id;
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
