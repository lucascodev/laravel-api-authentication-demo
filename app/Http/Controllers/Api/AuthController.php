<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\User\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: "/login",
        tags: ["Auth"],
        summary: "Login",
        description: "Authenticates a user and returns a Bearer Token",
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "user@example.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "P@ssw0rd!"),
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "login-successful",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "login-successful"),
                        new OA\Property(property: "access_token", type: "string"),
                        new OA\Property(property: "token_type", type: "string", example: "Bearer"),
                    ]
                )
            ),
            new OA\Response(response: 422, description: "invalid-credentials"),
        ]
    )]
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            // Always attribute the error to 'email' to prevent user enumeration
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'login-successful',
            'access_token' => $token,
            'token_type' => 'Bearer',
        ], 200);
    }

    #[OA\Get(
        path: "/auth/me",
        tags: ["Auth"],
        summary: "Authenticated user",
        description: "Returns the authenticated user data",
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "authenticated-user-data",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "data", ref: "#/components/schemas/UserResource"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "unauthenticated"),
        ]
    )]
    public function me(): UserResource
    {
        return new UserResource(auth()->user());
    }

    #[OA\Post(
        path: "/logout",
        tags: ["Auth"],
        summary: "Logout",
        description: "Revokes the current token of the authenticated user",
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "logout-successful",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "message", type: "string", example: "logout-successful"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "unauthenticated"),
        ]
    )]
    public function logout(): JsonResponse
    {
        auth()->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'logout-successful',
        ], 200);
    }
}
