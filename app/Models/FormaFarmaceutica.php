<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormaFarmaceutica extends Model
{
    protected $table = 'formas_farmaceuticas';

    protected $fillable = ['codigo', 'nombre', 'descripcion', 'estado'];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'forma_farmaceutica_id');
    }
}
