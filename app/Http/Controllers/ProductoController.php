<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Http\Resources\ProductoResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;
use App\Http\Requests\StoreProductoRequest;
use App\Http\Requests\UpdateProductoRequest;
use OpenApi\Attributes as OA;

class ProductoController extends Controller
{
    #[OA\Get(path: '/api/v1/productos', tags: ['Productos'], summary: 'Listar todos los productos', security: [['bearerAuth' => []]])]
    #[OA\Parameter(name: 'busqueda', in: 'query', required: false, schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'categoria_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer'))]
    #[OA\Parameter(name: 'precio_min', in: 'query', required: false, schema: new OA\Schema(type: 'number'))]
    #[OA\Parameter(name: 'precio_max', in: 'query', required: false, schema: new OA\Schema(type: 'number'))]
    #[OA\Parameter(name: 'orden', in: 'query', required: false, schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'dir', in: 'query', required: false, schema: new OA\Schema(type: 'string'))]
    #[OA\Parameter(name: 'por_pagina', in: 'query', required: false, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Lista de productos obtenida correctamente')]
    #[OA\Response(response: 500, description: 'Error interno del servidor')]
    public function index(Request $request)
    {
        try {
            $productos = Producto::with('categoria')
                ->buscar($request->busqueda)
                ->deCategoria($request->categoria_id)
                ->rangoPrecio($request->precio_min, $request->precio_max)
                ->orderBy(
                    $request->get('orden', 'nombre'),
                    $request->get('dir', 'asc')
                )
                ->paginate($request->get('por_pagina', 9));

            return ProductoResource::collection($productos);

        } catch (\Exception $e) {
            return response()->json([
                'error' => $e->getMessage()
            ], 500);
        }
    }

    #[OA\Post(path: '/api/v1/productos', tags: ['Productos'], summary: 'Crear un nuevo producto', security: [['bearerAuth' => []]])]
    #[OA\RequestBody(
        required: true,
        content: new OA\MediaType(
            mediaType: 'multipart/form-data',
            schema: new OA\Schema(
                required: ['nombre', 'precio', 'stock', 'categoria_id'],
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', example: 'Producto Genérico'),
                    new OA\Property(property: 'descripcion', type: 'string', example: 'Descripción del producto'),
                    new OA\Property(property: 'precio', type: 'number', example: 99.99),
                    new OA\Property(property: 'stock', type: 'integer', example: 50),
                    new OA\Property(property: 'categoria_id', type: 'integer', example: 1),
                    new OA\Property(property: 'imagen', type: 'string', format: 'binary')
                ]
            )
        )
    )]
    #[OA\Response(response: 201, description: 'Producto creado exitosamente')]
    #[OA\Response(response: 403, description: 'No autorizado')]
    #[OA\Response(response: 422, description: 'Error de validación')]
    public function store(StoreProductoRequest $request)
    {
        Gate::authorize('crear-producto');

        $data = $request->validated();

        if ($request->hasFile('imagen')) {
            $data['imagen'] = $request->file('imagen')
                ->store('productos', 'public');
        }

        $producto = Producto::create($data);

        return new ProductoResource($producto);
    }

    #[OA\Get(path: '/api/v1/productos/{producto}', tags: ['Productos'], summary: 'Obtener un producto específico', security: [['bearerAuth' => []]])]
    #[OA\Parameter(name: 'producto', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Detalles del producto')]
    #[OA\Response(response: 404, description: 'Producto no encontrado')]
    public function show(Producto $producto)
    {
        $producto->load('categoria');

        return new ProductoResource($producto);
    }

    #[OA\Put(path: '/api/v1/productos/{producto}', tags: ['Productos'], summary: 'Actualizar un producto', security: [['bearerAuth' => []]])]
    #[OA\Parameter(name: 'producto', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'nombre', type: 'string', example: 'Producto Actualizado'),
                new OA\Property(property: 'descripcion', type: 'string', example: 'Nueva descripción'),
                new OA\Property(property: 'precio', type: 'number', example: 149.99),
                new OA\Property(property: 'stock', type: 'integer', example: 20),
                new OA\Property(property: 'categoria_id', type: 'integer', example: 2)
            ]
        )
    )]
    #[OA\Response(response: 200, description: 'Producto actualizado exitosamente')]
    #[OA\Response(response: 403, description: 'No autorizado')]
    #[OA\Response(response: 404, description: 'Producto no encontrado')]
    #[OA\Response(response: 422, description: 'Error de validación')]
    public function update(UpdateProductoRequest $request, Producto $producto)
    {
        Gate::authorize('editar-producto');

        $data = $request->validated();

        if ($request->hasFile('imagen')) {
            if ($producto->imagen) {
                Storage::disk('public')->delete($producto->imagen);
            }
            $data['imagen'] = $request->file('imagen')
                ->store('productos', 'public');
        }

        $producto->update($data);

        if ($producto->stock <= 5) {
            broadcast(
                new \App\Events\StockBajoAlerta(
                    $producto,
                    $producto->stock
                )
            );
        }

        return new ProductoResource($producto);
    }

    #[OA\Delete(path: '/api/v1/productos/{producto}', tags: ['Productos'], summary: 'Eliminar un producto', security: [['bearerAuth' => []]])]
    #[OA\Parameter(name: 'producto', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))]
    #[OA\Response(response: 200, description: 'Producto eliminado correctamente')]
    #[OA\Response(response: 403, description: 'No autorizado')]
    #[OA\Response(response: 404, description: 'Producto no encontrado')]
    public function destroy(Producto $producto)
    {
        Gate::authorize('eliminar-producto');

        if ($producto->imagen) {
            Storage::disk('public')->delete($producto->imagen);
        }

        $producto->delete();

        return response()->json([
            'message' => 'Producto eliminado correctamente'
        ], 200);
    }
}