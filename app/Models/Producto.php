<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $fillable = [
        'nombre',
        'nombre_comercial',
        'descripcion',
        'codigo_producto',
        'codigo_barra',
        'precio',
        'stock',
        'categoria_id',
        'laboratorio_id',
        'forma_farmaceutica_id',
        'presentacion',
        'sinonimia_id',
    ];

    // Relación: Un producto pertenece a una Categoría
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function sinonimia(): BelongsTo
    {
        return $this->belongsTo(Sinonimia::class, 'sinonimia_id');
    }

    // Relación: Un producto puede tener muchas Sinonimias
    public function sinonimias()
    {
        return $this->hasMany(Sinonimia::class, 'producto_id');
    }
}
