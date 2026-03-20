<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Movimientos extends Model
{
    protected $fillable = [
        'producto_id',
        'user_id',
        'bodega_id',
        'tipo',
        'cantidad',
    ];

    public function bodega()
    {
        return $this->belongsTo(Bodegas::class, 'bodega_id');
    }
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
    public function producto()
    {
        return $this->belongsTo(Productos::class, 'producto_id');
    }
}
