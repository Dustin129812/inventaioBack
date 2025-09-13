<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingresos extends Model
{
    //
    protected $fillable = [
        'fecha_ingreso',
    ];
    public function productos()
    {
        return $this->belongsToMany(Productos::class, 'ingreso_producto', 'ingreso_id', 'producto_id')
                    ->withPivot('cantidad')
                    ->withTimestamps();
    }

    
}
