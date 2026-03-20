<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventario extends Model
{
    protected $fillable = [
        'producto_id',
        'bodega_id',
        'stock',
        'stock_minimo',
    ];
    public function bodega()
    {
        return $this->belongsToMany(Bodegas::class, 'bodega_id');
    }
    public function producto()
    {
        return $this->belongsToMany(Productos::class, 'product_id');
    }
}
