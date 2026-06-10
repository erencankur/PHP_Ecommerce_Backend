<?php

declare(strict_types=1);

namespace App\Http\Controller;

use App\Application\Catalog\CatalogService;
use App\Domain\Exception\ValidationException;
use App\Http\Request;
use App\Http\Response;

final class CatalogController
{
    public function __construct(private readonly CatalogService $catalog)
    {
    }

    public function listCategories(Request $request): Response
    {
        $parentId = $this->optionalPositiveInt($request->query('parent_id'), 'parent_id');

        return Response::success([
            'categories' => $this->catalog->listCategories($parentId),
        ]);
    }

    public function showCategory(Request $request): Response
    {
        $categoryId = $this->routePositiveInt($request, 'category_id');

        return Response::success([
            'category' => $this->catalog->getCategory($categoryId),
        ]);
    }

    public function categoryAttributes(Request $request): Response
    {
        $categoryId = $this->routePositiveInt($request, 'category_id');
        $includeInherited = filter_var($request->query('include_inherited', true), FILTER_VALIDATE_BOOLEAN);

        return Response::success([
            'attributes' => $this->catalog->attributesForCategory($categoryId, $includeInherited),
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

    private function optionalPositiveInt(mixed $value, string $field): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value <= 0) {
            throw new ValidationException([$field => ucfirst($field) . ' geçerli bir tam sayı olmalıdır.']);
        }

        return (int) $value;
    }
}
