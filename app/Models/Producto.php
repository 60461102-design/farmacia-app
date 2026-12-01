<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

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
        'concentacion',
        'accion_terapeutica',
        'unidad_medida',
        'usa_receta',
        'imagen',
        'sinonimia_id',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'stock' => 'integer',
            'usa_receta' => 'boolean',
        ];
    }

    // Relación: Un producto pertenece a una Categoría
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function laboratorio(): BelongsTo
    {
        return $this->belongsTo(Laboratorio::class, 'laboratorio_id');
    }

    public function formaFarmaceutica(): BelongsTo
    {
        return $this->belongsTo(FormaFarmaceutica::class, 'forma_farmaceutica_id');
    }

    public function sinonimia(): BelongsTo
    {
        return $this->belongsTo(Sinonimia::class, 'sinonimia_id');
    }

    // Relación: Un producto puede tener muchas Sinonimias
    public function sinonimias(): HasMany
    {
        return $this->hasMany(Sinonimia::class, 'producto_id');
    }

    /**
     * URL pública de la imagen del producto (o null si no tiene).
     */
    public function getImagenUrlAttribute(): ?string
    {
        if (! $this->imagen) {
            return null;
        }

        if (! str_starts_with($this->imagen, 'http')) {
            if (! Storage::disk('public')->exists($this->imagen)) {
                return null;
            }

            return Storage::disk('public')->url($this->imagen);
        }

        return $this->imagen;
    }
}
