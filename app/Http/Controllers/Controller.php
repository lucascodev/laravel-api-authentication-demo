<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "API REST Laravel",
    description: "API for user and product management",
    contact: new OA\Contact(email: "lucascodev@hotmail.com")
)]
#[OA\Server(
    url: "http://localhost:8000/api",
    description: "Local Server"
)]
#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    scheme: "bearer",
    bearerFormat: "Token"
)]
abstract class Controller
{
}
