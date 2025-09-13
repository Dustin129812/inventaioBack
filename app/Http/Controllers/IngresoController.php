<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Ingresos;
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
    public function show( Request $request)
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

    public function ingresar (Request $request)
    {
        $request->validate([
            'Fecha_ingreso' => 'required|date',
            'productos' => 'required|array',
            'productos.*.producto_id' => 'required|exists:productos,id',
            'productos.*.cantidad' => 'required|integer|min:1',
        ]);

         // Usar transacción para evitar inconsistencias
        DB::transaction(function () use ($request) {
            // Crear ingreso
            $ingreso = Ingresos::create([
                'fecha_ingreso' => $request->Fecha_ingreso,
            ]);

            // Recorrer productos y actualizar inventario
            foreach ($request->productos as $productoData) {
                $producto = Productos::findOrFail($productoData['producto_id']);

                // Incrementar la cantidad del producto
                $producto->increment('cantidad', $productoData['cantidad']);

                // Asociar el producto con el ingreso en la tabla pivote
                $ingreso->productos()->attach($producto->id, [
                    'cantidad' => $productoData['cantidad'],
                ]);
            }
        });

        return response()->json(['message' => 'Ingreso registrado exitosamente.']);
    }

}
