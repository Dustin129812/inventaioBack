<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Envios;
use App\Models\Inventario;
use App\Models\Movimientos;
use Illuminate\Support\Facades\DB;
use App\Models\Productos;

class EnvioController extends Controller
{
    //
    public function index()
    {
        $envios = Envios::with('productos')->get();
        return response()->json($envios);
    }

    public function show(Request $request)
    {
        $producto = $request->query('producto');
        $envio = Envios::whereHas('productos', function ($query) use ($producto) {
            $query->where('producto', $producto);
        })->with('productos')->first();

        if ($envio) {
            return response()->json($envio);
        } else {
            return response()->json(['message' => 'Envio no encontrado'], 404);
        }
    }

    public function enviar(Request $request)
    {
        $request->validate([
            'fecha_envio' => 'required|date',
            'direccion' => 'required|string',
            'productos' => 'required|array',
            'productos.*.producto_id' => 'required|exists:productos,id',
            'productos.*.cantidad' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($request) {

            $bodega = $request->user()->bodega;

            $envio = Envios::create([
                'fecha_envio' => $request->fecha_envio,
                'direccion' => $request->direccion,
                'user_id' => $request->user()->id,
                'bodega_id' => $bodega->id,
            ]);

            foreach ($request->productos as $productoData) {

                $producto = Productos::findOrFail($productoData['producto_id']);

                $inventario = Inventario::where('producto_id', $producto->id)
                    ->where('bodega_id', $bodega->id)
                    ->lockForUpdate()
                    ->first();

                if (!$inventario) {
                    throw new \Exception("El producto {$producto->nombre} no existe en esta bodega");
                }

                $cantidad = $productoData['cantidad'];

                if ($inventario->stock < $cantidad) {
                    throw new \Exception("Stock insuficiente para {$producto->nombre}");
                }

                $inventario->decrement('stock', $cantidad);

                $envio->productos()->attach($producto->id, [
                    'cantidad' => $cantidad,
                ]);

                Movimientos::create([
                    'producto_id' => $producto->id,
                    'bodega_id' => $bodega->id,
                    'user_id' => $request->user()->id,
                    'tipo' => 'envio',
                    'cantidad' => -$cantidad
                ]);
            }
        });

        return response()->json([
            'message' => 'Envio registrado exitosamente.'
        ]);
    }
}
