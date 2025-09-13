<?php

namespace App\Http\Controllers;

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
            'email' => 'required|email|unique:users',
            'password' => 'required|min:8',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password) // hash de contraseña
        ]);

        return response()->json(['message' => 'Usuario creado correctamente']);
    }

    // Login
    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

    // Usar JWTAuth para obtener token
    if (! $token = JWTAuth::attempt($credentials)) {
        return response()->json(['error' => 'Credenciales inválidas'], 401);
    }

    // Guardar JWT real en cookie HttpOnly
    $cookie = cookie(
    '__session',    // nombre
    $token,         // token JWT real
    60,            // minutos
    '/',            // path
    null,           // dominio, null = actual "el dominio del front"
    false,          // secure=false para HTTP (localhost) , true si es HTTPS o produccion
    true,           // httpOnly
    false,          // raw
    'Lax'          // sameSite = None para cross-origin o cualquier dominio, Lax para mismo dominio
);

    return response()->json(['message' => 'Login exitoso'])->cookie($cookie);
    }

    // Logout
    public function logout()
    {
        Auth::logout();
        // Borrar cookie
        $cookie = cookie('__session', '', -1);
        return response()->json(['message' => 'Logout exitoso'])->cookie($cookie);
    }

    // Obtener usuario autenticado
    public function me()
    {
        return response()->json(Auth::user());
    }
}
