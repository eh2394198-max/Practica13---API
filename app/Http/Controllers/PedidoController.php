<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use App\Models\Producto;
use App\Jobs\EnviarConfirmacionPedido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PedidoController extends Controller
{
    public function store(Request $request)
    {
        $pedido = DB::transaction(function () use ($request) {

            // Validar stock antes de crear el pedido
            foreach ($request->items as $item) {

                $producto = Producto::findOrFail($item['producto_id']);

                if ($producto->stock < $item['cantidad']) {
                    abort(
                        422,
                        "Stock insuficiente para el producto: {$producto->nombre}"
                    );
                }
            }

            // Calcular total
            $total = collect($request->items)->sum(function ($item) {
                return $item['precio_unitario'] * $item['cantidad'];
            });

            // Crear pedido
            $pedido = Pedido::create([
                'user_id' => auth()->id(),
                'total'   => $total,
            ]);

            // Crear items y descontar stock
            foreach ($request->items as $item) {

                $pedido->items()->create([
                    'producto_id'     => $item['producto_id'],
                    'cantidad'        => $item['cantidad'],
                    'precio_unitario' => $item['precio_unitario']
                ]);

                $producto = Producto::findOrFail($item['producto_id']);

                $producto->decrement(
                    'stock',
                    $item['cantidad']
                );
            }

            return $pedido;
        });

        // Despachar Job en segundo plano
        EnviarConfirmacionPedido::dispatch($pedido)
            ->delay(now()->addSeconds(5));

        // Transmitir evento por WebSockets
        broadcast(new \App\Events\NuevoPedidoRecibido($pedido))
            ->toOthers();

        return response()->json([
            'success'   => true,
            'message'   => 'Pedido creado correctamente',
            'pedido_id' => $pedido->id,
            'pedido'    => $pedido->load('items')
        ], 201);
    }

    public function show(Pedido $pedido)
    {
        return response()->json([
            'success' => true,
            'pedido'  => $pedido->load('items')
        ]);
    }
}