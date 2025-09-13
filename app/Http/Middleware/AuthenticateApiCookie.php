<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthenticateApiCookie
{
    public function handle($request, Closure $next)
    {
        Log::info('Cookie recibida:', ['cookie' => $request->cookie('__session')]);
        try {
        $token = $request->cookie('__session');
        if (!$token) {
            return response()->json(['error' => 'No autenticado'], 401);
        }

        $user = JWTAuth::setToken($token)->authenticate();
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'algun error',
            'message' => $e->getMessage()
        ], 401);
    }

    return $next($request);
    }
}
