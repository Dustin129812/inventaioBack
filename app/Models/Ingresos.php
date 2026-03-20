<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingresos extends Model
{
    //
    protected $fillable = [
        'fecha_ingreso',
        'bodega_id',
        'user_id'
        ];
    public function productos()
    {
        return $this->belongsToMany(Productos::class, 'ingreso_pivots', 'ingreso_id', 'producto_id')
                    ->withPivot('cantidad')
                    ->withTimestamps();
    }
    public function bodega(){
        return $this->belongsToMany(Bodegas::class,'bodega_id');
    }
    public function user(){
        return $this->belongsToMany(User::class,'user_id');
    }

}
