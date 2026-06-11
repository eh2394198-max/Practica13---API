<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Http\Resources\ProductoResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Gate;
use App\Http\Requests\StoreProductoRequest;
use App\Http\Requests\UpdateProductoRequest;

class ProductoController extends Controller
{
    // PRÁCTICA 07: Paginación y Filtros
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

    // Crear producto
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

    // Mostrar producto
    public function show(Producto $producto)
    {
        $producto->load('categoria');

        return new ProductoResource($producto);
    }

    // Actualizar producto
    public function update(UpdateProductoRequest $request, Producto $producto)
    {
        Gate::authorize('editar-producto');

        $data = $request->validated();

        if ($request->hasFile('imagen')) {

            // Eliminar imagen anterior
            if ($producto->imagen) {
                Storage::disk('public')->delete($producto->imagen);
            }

            $data['imagen'] = $request->file('imagen')
                ->store('productos', 'public');
        }

        $producto->update($data);

        // Validar si el stock bajó al límite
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

    // Eliminar producto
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