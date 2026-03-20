<?php

namespace App\Http\Controllers;

use App\Models\Bodegas;
use Illuminate\Http\Request;

class BodegaController extends Controller
{
    public function index()
    {
        $bodegas = Bodegas::all();
        return response()->json($bodegas);
    }

    public function create(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
        ]);

        $bodega = Bodegas::create([
            'name' => $request->name,
        ]);

        return response()->json([
            'message' => 'Bodega creada con éxito',
            'data' => $bodega
        ], 201);
    }

    public function update(Request $request, $id)
    {

        $request->validate([
            'name' => 'required|string',
        ]);

        $bodega = Bodegas::findOrFail($id);

        $bodega->update([
            'name' => $request->name,
        ]);

        return response()->json([
            'message' => 'Bodega actualizada con exito',
            'data' => $bodega
        ], 200);
    }

    public function delete($id)
    {
        $bodega = Bodegas::find($id);
        if (!$bodega) {
            return response()->json(['message' => 'bodega no encontrada'], 404);
        }
        $bodega->delete();
        return response()->json(['message' => 'Bodega eliminada exitosamente'], 200);
    }
}
