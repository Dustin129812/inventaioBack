<?php

namespace App\Http\Controllers;

use App\Models\Roles;
use Illuminate\Http\Request;

class RolController extends Controller
{
    //
    public function index()
    {
        return Roles::all();
    }

    public function create(Request $request)
    {
        $request->validate([
            'name' => 'required|string'
        ]);

        $rol = Roles::create([
            'name'=>$request->name
        ]);

        return response()->json([
            'message' => 'Rol creado',
            'rol' => $rol
        ]);
    }

    public function delete ($id) {
        $rol=Roles::find($id);
        if (!$rol) {
            return response()->json(['message'=>'Rol no encontrado'],404);
        }
        $rol->delete();
        return response()->json(['message' => 'Rol eliminado exitosamente']);
    }
}
