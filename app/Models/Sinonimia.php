<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sinonimia extends Model
{
    use HasFactory;

    protected $table = 'sinonimias';

    protected $fillable = ['nombre', 'descripcion', 'producto_id', 'denominacion_id'];

    // Relación: La sinonimia pertenece a un Producto específico
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function denominacion(): BelongsTo
    {
        return $this->belongsTo(DenominacionComunInternacional::class, 'denominacion_id');
    }
}
