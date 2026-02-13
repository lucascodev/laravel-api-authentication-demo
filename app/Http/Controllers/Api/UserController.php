<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use OpenApi\Attributes as OA;

class UserController extends Controller
{
    #[OA\Get(
        path: "/users",
        tags: ["Users"],
        summary: "List users",
        description: "Returns a paginated list of users with optional filters (Public Route)",
        parameters: [
            new OA\Parameter(name: "name", in: "query", required: false, description: "Filter by name (partial match)", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "email", in: "query", required: false, description: "Filter by email (partial match)", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "per_page", in: "query", required: false, description: "Items per page (default: 15)", schema: new OA\Schema(type: "integer", default: 15)),
            new OA\Parameter(name: "page", in: "query", required: false, description: "Page number", schema: new OA\Schema(type: "integer", default: 1)),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: "Paginated list of users",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "data",
                            type: "array",
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: "id", type: "integer"),
                                    new OA\Property(property: "name", type: "string"),
                                    new OA\Property(property: "email", type: "string"),
                                    new OA\Property(property: "created_at", type: "string", format: "date-time"),
                                ]
                            )
                        ),
                        new OA\Property(property: "links", type: "object"),
                        new OA\Property(
                            property: "meta",
                            type: "object",
                            properties: [
                                new OA\Property(property: "current_page", type: "integer"),
                                new OA\Property(property: "last_page", type: "integer"),
                                new OA\Property(property: "per_page", type: "integer"),
                                new OA\Property(property: "total", type: "integer"),
                            ]
                        ),
                    ]
                )
            ),
        ]
    )]
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = User::query();

        // 'ilike' is PostgreSQL-specific for case-insensitive matching
        if ($request->filled('name')) {
            $query->where('name', 'ilike', "%{$request->name}%");
        }

        if ($request->filled('email')) {
            $query->where('email', 'ilike', "%{$request->email}%");
        }

        $perPage = min((int) $request->input('per_page', 15), 100);

        return UserResource::collection($query->paginate($perPage));
    }
}
