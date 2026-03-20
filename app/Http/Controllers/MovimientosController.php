<?php

namespace App\Http\Controllers;

use App\Models\Movimientos;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MovimientosController extends Controller
{
    //
    public function kardex($inicio, $fin, $userId)
    {
        $movimiento = Movimientos::with('producto', 'user')
            ->where('user_id', $userId)
            ->whereBetween('created_at', [
                Carbon::parse($inicio)->startOfDay(),
                Carbon::parse($fin)->endOfDay()
            ])
            ->get();

        return response()->json($movimiento);
    }
}
