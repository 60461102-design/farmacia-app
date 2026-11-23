<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Laboratorio extends Model
{
    protected $fillable = [
        'nombre',
        'persona_contacto',
        'telefono',
        'email',
        'direccion',
        'estado',
    ];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'laboratorio_id');
    }
}
