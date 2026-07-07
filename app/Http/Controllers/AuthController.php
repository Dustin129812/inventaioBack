<?php

namespace App\Http\Controllers;

use App\Models\Bodegas;
use App\Models\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    // Registro de usuario
    public function register(Request $request)
{
    $request->validate([
        'name' => 'required|string',
        'email' => 'required|email|unique:users,email',
        'roleId' => 'required|exists:roles,id',
        'bodegaId' => 'required|exists:bodegas,id',
        'password' => 'required|min:8',
    ]);

    $user = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'role_id' => $request->roleId,
        'bodega_id' => $request->bodegaId,
        'password' => Hash::make($request->password)
    ]);

    return response()->json([
        'message' => 'Usuario creado correctamente',
        'user' => $user
    ], 201);
}

    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        // Usar JWTAuth para obtener token
        if (! $token = JWTAuth::attempt($credentials)) {
            return response()->json(['error' => 'Credenciales inválidas'], 401);
        }

        // // Guardar JWT real en cookie HttpOnly
        // $cookie = cookie(
        //     '__session',    // nombre
        //     $token,         // token JWT real
        //     60,            // minutos
        //     '/',            // path
        //     null,           // dominio, null = actual "el dominio del front"
        //     true,          // secure=false para HTTP (localhost) , true si es HTTPS o produccion
        //     true,           // httpOnly
        //     false,          // raw
        //     'None'          // sameSite = None para cross-origin o cualquier dominio, Lax para mismo dominio
        // );

        // return response()->json(['message' => 'Login exitoso'])->cookie($cookie); para probar que funcione comentamos
        return response()->json([
            'message' => 'Login exitoso',
            'token' => $token,
            'user' => auth()->user()
        ]);
    }

    // Logout
    public function logout()
    {
        // Auth::logout();
        // // Borrar cookie
        // $cookie = cookie('__session', '', -1);
        // return response()->json(['message' => 'Logout exitoso'])->cookie($cookie);
        JWTAuth::invalidate(JWTAuth::getToken());
        return response()->json(['message' => 'Logout exitoso']);
    }

    // Obtener usuario autenticado
    public function me()
    {
        // $user = Auth::user();

        // if (!$user) {
        //     return response()->json(['message' => 'no autenticado'], 401);
        // }

        // $user->load(['bodega','role']);

        // return response()->json([
        //     'name'   => $user->name,
        //     'bodega' => $user->bodega?->name ?? 'Sin bodega',
        //     'rol'    => $user->role?->name ?? 'Sin rol'
        // ]);
        $user = auth()->user();
        if (!$user) {
            return response()->json(['message' => 'No autenticado'], 401);
        }

        $user->load(['bodega', 'role']);

        return response()->json([
            'name'   => $user->name,
            'bodega' => $user->bodega?->name ?? 'Sin bodega',
            'rol'    => $user->role?->name ?? 'Sin rol'
        ]);
    
    }
    public function index(){
        $bodega=Auth::user()->bodega->id;
        if (!$bodega) {
            return response()->json(['message'=>'Usuario no autenticado o sin bodega'],404);
        }
        $users = User::with('role','bodega')->where('bodega_id',$bodega)->get();

        return response()->json($users);
    }
}
