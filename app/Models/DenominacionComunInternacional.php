<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DenominacionComunInternacional extends Model
{
    protected $table = 'denominaciones_comunes_internacionales';

    protected $fillable = ['nombre', 'descripcion', 'estado'];

    public function sinonimias(): HasMany
    {
        return $this->hasMany(Sinonimia::class, 'denominacion_id');
    }
}
