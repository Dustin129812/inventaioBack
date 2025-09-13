<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Envios extends Model
{
    //
    protected $fillable = [
        'fecha_envio',
    ];
    public function productos()
    {
        return $this->belongsToMany(Productos::class, 'envio_producto', 'envio_id', 'producto_id')
                    ->withPivot('cantidad')
                    ->withTimestamps();
    }
}
