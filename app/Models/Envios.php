<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Envios extends Model
{
    //
    protected $fillable = [
        'fecha_envio',
        'direccion',
        'estado',
        'bodega_id',
        'user_id',
    ];
    public function productos()
    {
        return $this->belongsToMany(Productos::class, 'envio_pivots', 'envio_id', 'producto_id')
            ->withPivot('cantidad')
            ->withTimestamps();
    }
}
