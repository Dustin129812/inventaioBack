<?php

namespace App\Http\Controllers;

use App\Models\Inventario;
use Illuminate\Http\Request;
use App\Models\Productos;
use Illuminate\Support\Facades\DB;

class ProductoController extends Controller
{
    //
    public function store(Request $request)
    {
        $request->validate([
            'codigo' => 'required|string|unique:productos,codigo',
            'nombre' => 'required|string',
            'item' => 'nullable|string',
        ]);

        $bodega = $request->user()->bodega;

        if (!$bodega) {
            return response()->json([
                'message' => 'El usuario no tiene una bodega asignada'
            ], 400);
        }

        $producto = DB::transaction(function () use ($request, $bodega) {
            $producto = Productos::create([
                'codigo' => $request->codigo,
                'nombre' => $request->nombre,
                'item' => $request->item,
            ]);

            Inventario::create([
                'producto_id' => $producto->id,
                'bodega_id' => $bodega->id,
                'stock' => 0,
            ]);

            return $producto;
        });

        return response()->json([
            'message' => 'Producto creado',
            'producto' => $producto
        ], 201);
    }

    public function queryProductos(Request $request)
    {
        $bodega = $request->user()->bodega;

        return Productos::join('inventarios', 'productos.id', '=', 'inventarios.producto_id')
            ->where('inventarios.bodega_id', $bodega->id)
            ->select(
                'productos.id',
                'productos.codigo',
                'productos.nombre',
                'productos.item',
                'inventarios.stock'
            );
    }

    public function index(Request $request)
    {
        $productos = $this->queryProductos($request)->get();

        return response()->json($productos);
    }

    public function show($id)
    {
        $producto = Productos::find($id);

        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        return response()->json($producto);
    }

    public function update(Request $request, $id)
    {
        $producto = Productos::find($id);

        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        $request->validate([
            'nombre' => 'sometimes|required|string|max:255',
            'codigo' => 'sometimes|required|string|max:255',
            'item' => 'sometimes|required',
        ]);

        if ($request->has('nombre')) {
            $producto->nombre = $request->nombre;
        }

        if ($request->has('codigo')) {
            $producto->codigo = $request->codigo;
        }

        if ($request->has('item')) {
            $producto->item = $request->item;
        }

        $producto->save();

        return response()->json([
            'message' => 'Producto actualizado exitosamente',
            'producto' => $producto
        ]);
    }

    public function delete($id)
    {
        $producto = Productos::find($id);

        if (!$producto) {
            return response()->json(['message' => 'Producto no encontrado'], 404);
        }

        $producto->delete();

        return response()->json([
            'message' => 'Producto eliminado exitosamente'
        ]);
    }
}
