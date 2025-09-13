<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Productos extends Model
{
    //
    protected $fillable = [
        'item',
        'codigo',
        'nombre',
        'cantidad',
    ];
}
