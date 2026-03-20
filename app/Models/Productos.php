<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Productos extends Model
{
    //
    use SoftDeletes;
    protected $fillable = [
        'item',
        'codigo',
        'nombre',
    ];

    public function bodega(){
        return $this->belongsTo(Bodegas::class,'bodega_id');
    }
    protected function casts(): array
    {
        return [
            'deleted_at' => 'datetime',
        ];
    }
}
