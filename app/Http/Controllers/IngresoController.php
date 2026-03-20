<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ingresos;
use App\Models\Inventario;
use App\Models\Movimientos;
use Illuminate\Support\Facades\DB;
use App\Models\Productos;

class IngresoController extends Controller
{
    //
    public function index()
    {
        $ingresos = Ingresos::with('productos')->get();
        return response()->json($ingresos);
    }
    public function show(Request $request)
    {
        $producto = $request->query('producto');
        $ingreso = Ingresos::whereHas('productos', function ($query) use ($producto) {
            $query->where('producto', $producto);
        })->with('productos')->first();
        if ($ingreso) {
            return response()->json($ingreso);
        } else {
            return response()->json(['message' => 'Ingreso no encontrado'], 404);
        }
    }

    public function ingresar(Request $request)
    {
        $request->validate([
            'fecha_ingreso' => 'required|date',
            'productos' => 'required|array',
            'productos.*.producto_id' => 'required|exists:productos,id',
            'productos.*.cantidad' => 'required|integer|min:1',
        ]);

        DB::transaction(function () use ($request) {

            $bodega = $request->user()->bodega;
            $ingreso = Ingresos::create([
                'fecha_ingreso' => $request->fecha_ingreso,
                'user_id' => $request->user()->id,
                'bodega_id' => $bodega->id,
            ]);


            foreach ($request->productos as $productoData) {

                $producto = Productos::findOrFail($productoData['producto_id']);
                $cantidad = $productoData['cantidad'];

                // actualizar o crear inventario
                $inventario = Inventario::updateOrCreate(
                    [
                        'producto_id' => $producto->id,
                        'bodega_id' => $bodega->id,
                    ],
                    []
                );

                $inventario->increment('stock', $cantidad);


                $ingreso->productos()->attach($producto->id, [
                    'cantidad' => $cantidad,
                ]);

                Movimientos::create([
                    'producto_id' => $producto->id,
                    'bodega_id' => $bodega->id,
                    'user_id' => $request->user()->id,
                    'tipo' => 'ingreso',
                    'cantidad' => $cantidad
                ]);
            }
        });

        return response()->json([
            'message' => 'Ingreso registrado exitosamente.'
        ]);
    }
}
