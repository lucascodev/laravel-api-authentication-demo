<?php

namespace App\Http\Resources\Product;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: "ProductResource",
    properties: [
        new OA\Property(property: "id", type: "string", format: "uuid", example: "9e4e2c1a-3b4d-4f5e-8a6b-7c8d9e0f1a2b"),
        new OA\Property(property: "name", type: "string", example: "Dell Notebook"),
        new OA\Property(property: "value", type: "number", format: "float", example: 2599.90),
        new OA\Property(property: "description", type: "string", example: "Notebook with 16GB RAM and 512GB SSD"),
        new OA\Property(
            property: "user",
            type: "object",
            properties: [
                new OA\Property(property: "id", type: "string", format: "uuid"),
                new OA\Property(property: "name", type: "string"),
            ]
        ),
        new OA\Property(property: "created_at", type: "string", example: "2026-01-01 00:00:00"),
    ]
)]
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'value' => $this->value,
            'description' => $this->description,
            'user' => [
                'id' => $this->user->id,
                'name' => $this->user->name,
            ],
            'created_at' => $this->created_at->format('Y-m-d H:i:s'),
        ];
    }
}
