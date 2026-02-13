<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Resources\Product\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class ProductController extends Controller
{
    private const PRODUCT_SCHEMA_REF = '#/components/schemas/ProductResource';
    private const PRODUCT_PATH_ID = '/products/{id}';
    private const TAG = 'Products';
    private const UNAUTHENTICATED = 'unauthenticated';
    private const INSUFFICIENT_PERMISSIONS = 'insufficient-permissions';
    private const NOT_FOUND = 'resource-not-found';
    private const INVALID_DATA = 'invalid-data';
    private const PRODUCT_ID_DESCRIPTION = 'Product ID';

    #[OA\Get(
        path: "/products",
        tags: [self::TAG],
        summary: "List products",
        description: "Returns a paginated list of products. Admins see all products, regular users see only their own (Protected Route)",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "name", in: "query", required: false, description: "Filter by name (partial match)", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "per_page", in: "query", required: false, description: "Items per page (default: 15)", schema: new OA\Schema(type: "integer", default: 15)),
            new OA\Parameter(name: "page", in: "query", required: false, description: "Page number", schema: new OA\Schema(type: "integer", default: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "paginated-list-of-products",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "data", type: "array", items: new OA\Items(ref: self::PRODUCT_SCHEMA_REF)),
                        new OA\Property(property: "links", type: "object"),
                        new OA\Property(property: "meta", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: self::UNAUTHENTICATED),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::with('user');

        if (!auth()->user()->hasPermissionTo('view-any-products')) {
            $query->where('user_id', auth()->id());
        }

        // 'ilike' is PostgreSQL-specific for case-insensitive matching
        if ($request->filled('name')) {
            $query->where('name', 'ilike', "%{$request->name}%");
        }

        $perPage = min((int) $request->input('per_page', 15), 100);

        return ProductResource::collection($query->paginate($perPage));
    }

    #[OA\Get(
        path: self::PRODUCT_PATH_ID,
        tags: [self::TAG],
        summary: "Show product",
        description: "Returns a specific product by ID (Protected Route)",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: self::PRODUCT_ID_DESCRIPTION, schema: new OA\Schema(type: "string", format: "uuid")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "product-details",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "data", ref: self::PRODUCT_SCHEMA_REF),
                    ]
                )
            ),
            new OA\Response(response: 401, description: self::UNAUTHENTICATED),
            new OA\Response(response: 403, description: self::INSUFFICIENT_PERMISSIONS),
            new OA\Response(response: 404, description: self::NOT_FOUND),
        ]
    )]
    public function show(Product $product): ProductResource|JsonResponse
    {
        if (!auth()->user()->hasPermissionTo('view-any-products') && $product->user_id !== auth()->id()) {
            return response()->json([
                'message' => self::INSUFFICIENT_PERMISSIONS,
            ], 403);
        }

        return new ProductResource($product->load('user'));
    }

    #[OA\Post(
        path: "/products",
        tags: [self::TAG],
        summary: "Create product",
        description: "Allows the creation of new products (Protected Route)",
        security: [["bearerAuth" => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name", "value", "description"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Dell Notebook"),
                    new OA\Property(property: "value", type: "number", format: "float", example: 2599.90),
                    new OA\Property(property: "description", type: "string", example: "Notebook with 16GB RAM and 512GB SSD"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: "product-created-successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "data", ref: self::PRODUCT_SCHEMA_REF),
                    ]
                )
            ),
            new OA\Response(response: 401, description: self::UNAUTHENTICATED),
            new OA\Response(response: 422, description: self::INVALID_DATA),
        ]
    )]
    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = Product::create([
            'name' => $request->name,
            'value' => $request->value,
            'description' => $request->description,
            'user_id' => auth()->id(),
        ]);

        return (new ProductResource($product->load('user')))
            ->response()
            ->setStatusCode(201);
    }

    #[OA\Put(
        path: self::PRODUCT_PATH_ID,
        tags: [self::TAG],
        summary: "Update product",
        description: "Updates an existing product. Regular users can only update their own products, admins can update any (Protected Route)",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: self::PRODUCT_ID_DESCRIPTION, schema: new OA\Schema(type: "string", format: "uuid")),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Updated Notebook"),
                    new OA\Property(property: "value", type: "number", format: "float", example: 2999.90),
                    new OA\Property(property: "description", type: "string", example: "Updated description"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "product-updated-successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "data", ref: self::PRODUCT_SCHEMA_REF),
                    ]
                )
            ),
            new OA\Response(response: 401, description: self::UNAUTHENTICATED),
            new OA\Response(response: 403, description: self::INSUFFICIENT_PERMISSIONS),
            new OA\Response(response: 404, description: self::NOT_FOUND),
            new OA\Response(response: 422, description: self::INVALID_DATA),
        ]
    )]
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        if (!auth()->user()->hasPermissionTo('update-any-products') && $product->user_id !== auth()->id()) {
            return response()->json([
                'message' => self::INSUFFICIENT_PERMISSIONS,
            ], 403);
        }

        $product->update($request->validated());

        return (new ProductResource($product->load('user')))
            ->response()
            ->setStatusCode(200);
    }

    #[OA\Delete(
        path: self::PRODUCT_PATH_ID,
        tags: [self::TAG],
        summary: "Delete product",
        description: "Deletes a product. Regular users can only delete their own products, admins can delete any (Protected Route)",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: self::PRODUCT_ID_DESCRIPTION, schema: new OA\Schema(type: "string", format: "uuid")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "product-deleted-successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "product-deleted-successfully"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: self::UNAUTHENTICATED),
            new OA\Response(response: 403, description: self::INSUFFICIENT_PERMISSIONS),
            new OA\Response(response: 404, description: self::NOT_FOUND),
        ]
    )]
    public function destroy(Product $product): JsonResponse
    {
        if (!auth()->user()->hasPermissionTo('delete-any-products') && $product->user_id !== auth()->id()) {
            return response()->json([
                'message' => self::INSUFFICIENT_PERMISSIONS,
            ], 403);
        }

        $product->delete();

        return response()->json([
            'message' => 'product-deleted-successfully',
        ]);
    }
}
