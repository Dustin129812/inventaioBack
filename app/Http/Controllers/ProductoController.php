<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Productos;
class ProductoController extends Controller
{
    //
    public function create(Request $request) {
        $request->validate([
            'nombre' => 'required|string|max:255',
            'cantidad' => 'required|integer|min:0',
        ]);

        $producto = new Productos();
        $producto->nombre = $request->nombre;
        $producto->cantidad = $request->cantidad;
        $producto->save();

        return response()->json(['message' => 'Producto creado exitosamente', 'producto' => $producto], 201);
    }

    public function index() {
        $productos = Productos::all();
        return response()->json($productos);
    }

    public function show($id) {
        $producto = Productos::find($id);
        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }
        return response()->json($producto);
    }

    public function update(Request $request, $id) {
        $producto = Productos::find($id);
        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        $request->validate([
            'nombre' => 'sometimes|required|string|max:255',
            'cantidad' => 'sometimes|required|integer|min:0',
        ]);

        if ($request->has('nombre')) {
            $producto->nombre = $request->nombre;
        }
        if ($request->has('cantidad')) {
            $producto->cantidad = $request->cantidad;
        }
        $producto->save();

        return response()->json(['message' => 'Producto actualizado exitosamente', 'producto' => $producto]);
    }

    public function delete($id) {
        $producto = Productos::find($id);
        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }
        $producto->delete();
        return response()->json(['message' => 'Producto eliminado exitosamente']);
    }


}
