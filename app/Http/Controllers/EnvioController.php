<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Envios;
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

    public function show( Request $request)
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

    public function enviar(Request $request){
        $request->validate([
            'fecha_envio' => 'required|date',
            'direccion' => 'required|string',
            'productos' => 'required|array',
            'productos.*.producto_id' => 'required|exists:productos,id',
            'productos.*.cantidad' => 'required|integer|min:1',
        ]);
        // Usar transacción  para evitar inconsistencias
        DB::transaction(function () use ($request) {
            // Crear envio
            $envio = Envios::create([
                'fecha_envio' => $request->fecha_envio,
                'direccion' => $request->direccion,
            ]);

            // Asociar productos al envio
            foreach ($request->productos as $productoData) {
                $producto = Productos::findOrFail($productoData['producto_id']);

                // Validar stock suficiente
                    if ($producto->cantidad < $productoData['cantidad']) {
                        throw new \Exception("Stock insuficiente para el producto ID {$producto->id}");
                    }

                // Restar la cantidad del stock
                $producto->decrement('cantidad', $productoData['cantidad']);

                // Asociar el producto con el envío
                $envio->productos()->attach($producto->id, [
                    'cantidad' => $productoData['cantidad'],
                ]);
            }
        });

        return response()->json(['message' => 'Envio registrado exitosamente.']);
    }


}
