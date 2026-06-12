<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    title: "Mi Tienda Online API",
    version: "1.0.0",
    description: "API REST para gestión de tienda Vue + Laravel"
)]
#[OA\SecurityScheme(
    securityScheme: "bearerAuth",
    type: "http",
    scheme: "bearer",
    bearerFormat: "sanctum-token"
)]
abstract class Controller
{
    //
}