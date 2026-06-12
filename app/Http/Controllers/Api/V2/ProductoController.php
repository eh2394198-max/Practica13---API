<?php

namespace App\Http\Controllers\Api\V2;

use App\Http\Controllers\ProductoController as V1ProductoController;
use App\Models\Producto;
use App\Http\Resources\ProductoResource;
use Illuminate\Http\Request;

class ProductoController extends V1ProductoController
{
    public function index(Request $request)
    {
        // v2: agrega búsqueda full-text con MySQL FULLTEXT
        $query = Producto::with('categoria');

        if ($request->q) {
            $query->whereFullText(['nombre', 'descripcion'], $request->q);
        }

        return ProductoResource::collection(
            $query->paginate(15)
        );
    }
}