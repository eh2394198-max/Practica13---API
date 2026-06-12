<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\CategoriaController;
use Illuminate\Support\Facades\Broadcast;

// RUTA DE ESCAPE: Resuelve el redireccionamiento de Sanctum si se accede desde navegador
Route::get('/login-error', function () {
    return response()->json(['message' => 'Unauthenticated.'], 401);
})->name('login');

// Rutas de WebSockets (Fuera de v1 y v2 para no romper la Práctica 12)
Broadcast::routes(['middleware' => ['auth:sanctum']]);

// ── Versión 1 (estable, la que usa tu frontend actual) ──────────────────
Route::prefix('v1')->name('v1.')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
        
        // CRUD de Productos y Categorías
        Route::apiResource('productos', ProductoController::class);
        Route::apiResource('categorias', CategoriaController::class);
        Route::get('categorias/{categoria}/productos', [CategoriaController::class, 'productos']);

        // Rutas de Pedidos (Práctica 11)
        Route::post('/pedidos', [PedidoController::class, 'store']);
        Route::get('/pedidos/{pedido}', [PedidoController::class, 'show']);
    });
});

// ── Versión 2 (nuevas funcionalidades) ───────────────────────────────────
Route::prefix('v2')->name('v2.')->group(function () {
    Route::middleware('auth:sanctum')->group(function () {
        Route::apiResource('productos', \App\Http\Controllers\Api\V2\ProductoController::class);
    });
});