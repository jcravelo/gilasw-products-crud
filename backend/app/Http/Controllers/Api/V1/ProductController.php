<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\Status;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    private const DEFAULT_PER_PAGE = 15;

    private const MAX_PER_PAGE = 100;

    // Allow-list of sortable columns; raw column input is never trusted.
    private const SORTABLE = ['name', 'price', 'stock', 'created_at'];

    // List + search. `q` matches name/sku/category name; combined with filters,
    // sorting and pagination. Public default is sellable only; `all=true` or an
    // explicit `status_id` opts into other states.
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::query()->with(['category', 'status']);

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhereHas('category', fn ($c) => $c->where('name', 'like', "%{$q}%"));
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        if ($request->filled('status_id')) {
            $query->where('status_id', (int) $request->query('status_id'));
        } elseif (! $request->boolean('all')) {
            $query->where('status_id', Status::ENABLE);
        }

        $sort = in_array($request->query('sort'), self::SORTABLE, true)
            ? $request->query('sort')
            : 'name';
        $dir = $request->query('dir') === 'desc' ? 'desc' : 'asc';
        $query->orderBy($sort, $dir);

        $perPage = (int) $request->query('per_page', self::DEFAULT_PER_PAGE);
        $perPage = max(1, min($perPage, self::MAX_PER_PAGE));

        return ProductResource::collection($query->paginate($perPage)->withQueryString());
    }

    // Fetch one product by id, any status (the admin UI must reach quarantined rows).
    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load(['category', 'status']));
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create($request->validated());

        return (new ProductResource($product->load(['category', 'status'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        $product->update($request->validated());

        return new ProductResource($product->load(['category', 'status']));
    }

    // Soft delete so order history is never orphaned.
    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json(null, 204);
    }
}
