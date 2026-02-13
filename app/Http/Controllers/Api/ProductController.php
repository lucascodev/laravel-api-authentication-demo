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
    #[OA\Get(
        path: "/products",
        tags: ["Products"],
        summary: "List products",
        description: "Returns a paginated list of products with optional filters (Protected Route)",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "name", in: "query", required: false, description: "Filter by name (partial match)", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "per_page", in: "query", required: false, description: "Items per page (default: 15)", schema: new OA\Schema(type: "integer", default: 15)),
            new OA\Parameter(name: "page", in: "query", required: false, description: "Page number", schema: new OA\Schema(type: "integer", default: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Paginated list of products",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "array",
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: "id", type: "integer"),
                                    new OA\Property(property: "name", type: "string"),
                                    new OA\Property(property: "value", type: "number"),
                                    new OA\Property(property: "description", type: "string"),
                                    new OA\Property(
                                        property: "user",
                                        type: "object",
                                        properties: [
                                            new OA\Property(property: "id", type: "integer"),
                                            new OA\Property(property: "name", type: "string"),
                                        ]
                                    ),
                                    new OA\Property(property: "created_at", type: "string"),
                                ]
                            )
                        ),
                        new OA\Property(property: "links", type: "object"),
                        new OA\Property(property: "meta", type: "object"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Product::with('user');

        // 'ilike' is PostgreSQL-specific for case-insensitive matching
        if ($request->filled('name')) {
            $query->where('name', 'ilike', "%{$request->name}%");
        }

        $perPage = min((int) $request->input('per_page', 15), 100);

        return ProductResource::collection($query->paginate($perPage));
    }

    #[OA\Get(
        path: "/products/{id}",
        tags: ["Products"],
        summary: "Show product",
        description: "Returns a specific product by ID (Protected Route)",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: "Product ID", schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Product details",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer"),
                                new OA\Property(property: "name", type: "string"),
                                new OA\Property(property: "value", type: "number"),
                                new OA\Property(property: "description", type: "string"),
                                new OA\Property(
                                    property: "user",
                                    type: "object",
                                    properties: [
                                        new OA\Property(property: "id", type: "integer"),
                                        new OA\Property(property: "name", type: "string"),
                                    ]
                                ),
                                new OA\Property(property: "created_at", type: "string"),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 404, description: "Product not found"),
        ]
    )]
    public function show(Product $product): ProductResource
    {
        return new ProductResource($product->load('user'));
    }

    #[OA\Post(
        path: "/products",
        tags: ["Products"],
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
                description: "Product created successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer"),
                                new OA\Property(property: "name", type: "string"),
                                new OA\Property(property: "value", type: "number"),
                                new OA\Property(property: "description", type: "string"),
                                new OA\Property(
                                    property: "user",
                                    type: "object",
                                    properties: [
                                        new OA\Property(property: "id", type: "integer"),
                                        new OA\Property(property: "name", type: "string"),
                                    ]
                                ),
                                new OA\Property(property: "created_at", type: "string"),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 422, description: "Invalid data"),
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
        path: "/products/{id}",
        tags: ["Products"],
        summary: "Update product",
        description: "Updates an existing product. Only the product owner can update it (Protected Route)",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: "Product ID", schema: new OA\Schema(type: "integer")),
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
                description: "Product updated successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer"),
                                new OA\Property(property: "name", type: "string"),
                                new OA\Property(property: "value", type: "number"),
                                new OA\Property(property: "description", type: "string"),
                                new OA\Property(
                                    property: "user",
                                    type: "object",
                                    properties: [
                                        new OA\Property(property: "id", type: "integer"),
                                        new OA\Property(property: "name", type: "string"),
                                    ]
                                ),
                                new OA\Property(property: "created_at", type: "string"),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Product not found"),
            new OA\Response(response: 422, description: "Invalid data"),
        ]
    )]
    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        if ($product->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'You are not allowed to update this product.',
            ], 403);
        }

        $product->update($request->validated());

        return (new ProductResource($product->load('user')))
            ->response()
            ->setStatusCode(200);
    }

    #[OA\Delete(
        path: "/products/{id}",
        tags: ["Products"],
        summary: "Delete product",
        description: "Deletes a product. Only the product owner can delete it (Protected Route)",
        security: [["bearerAuth" => []]],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: "Product ID", schema: new OA\Schema(type: "integer")),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Product deleted successfully",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "Product deleted successfully."),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "Unauthenticated"),
            new OA\Response(response: 403, description: "Forbidden"),
            new OA\Response(response: 404, description: "Product not found"),
        ]
    )]
    public function destroy(Product $product): JsonResponse
    {
        if ($product->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'You are not allowed to delete this product.',
            ], 403);
        }

        $product->delete();

        return response()->json([
            'message' => 'Product deleted successfully.',
        ]);
    }
}
