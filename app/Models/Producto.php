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
        'imagen_data',
        'imagen_mime',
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
     * URL de la imagen del producto.
     *
     * Prioriza la copia guardada en la base de datos para que la imagen siga
     * disponible aunque el servidor borre los archivos (por ejemplo, en un
     * despliegue con disco efímero). Si no existe esa copia, usa el archivo
     * del disco público.
     */
    public function getImagenUrlAttribute(): ?string
    {
        if (filled($this->imagen_data)) {
            return route('admin.productos.imagen', [
                'producto' => $this,
                'v' => $this->updated_at?->timestamp,
            ], false);
        }

        if (! $this->imagen) {
            return null;
        }

        if (str_starts_with($this->imagen, 'http')) {
            return $this->imagen;
        }

        if (! Storage::disk('public')->exists($this->imagen)) {
            return null;
        }

        return '/storage/'.ltrim($this->imagen, '/');
    }

    /**
     * Contenido binario de la imagen guardada en la base de datos.
     */
    public function getImagenBinariaAttribute(): ?string
    {
        if (blank($this->imagen_data)) {
            return null;
        }

        $binaria = base64_decode((string) $this->imagen_data, true);

        return $binaria === false ? null : $binaria;
    }
}
