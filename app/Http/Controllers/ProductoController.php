<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\FormaFarmaceutica;
use App\Models\Laboratorio;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Sinonimia;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductoController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->string('buscar')->trim()->toString();
        $categoriaId = $request->integer('categoria_id');
        $stock = $request->string('stock')->trim()->toString();

        $productos = Producto::query()
            ->with(['categoria', 'laboratorio', 'formaFarmaceutica', 'sinonimia.denominacion'])
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->where(function ($query) use ($busqueda): void {
                    $query->where('nombre', 'like', "%{$busqueda}%")
                        ->orWhere('nombre_comercial', 'like', "%{$busqueda}%")
                        ->orWhere('codigo_producto', 'like', "%{$busqueda}%")
                        ->orWhere('codigo_barra', 'like', "%{$busqueda}%")
                        ->orWhereHas('laboratorio', fn ($query) => $query->where('nombre', 'like', "%{$busqueda}%"))
                        ->orWhereHas('categoria', fn ($query) => $query->where('nombre', 'like', "%{$busqueda}%"));
                });
            })
            ->when($categoriaId > 0, fn ($query) => $query->where('categoria_id', $categoriaId))
            ->when($stock === 'bajo', fn ($query) => $query->where('stock', '>', 0)->where('stock', '<=', 10))
            ->when($stock === 'agotado', fn ($query) => $query->where('stock', 0))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $categorias = Categoria::query()->orderBy('nombre')->get();
        $laboratorios = Laboratorio::query()->orderBy('nombre')->get();
        $formasFarmaceuticas = FormaFarmaceutica::query()
            ->where('estado', 'activo')
            ->orderBy('nombre')
            ->get();
        $presentaciones = Presentacion::where('estado', 'activo')->orderBy('nombre')->get();
        $sinonimias = Sinonimia::query()
            ->with('denominacion')
            ->whereHas('denominacion', fn ($query) => $query->where('estado', 'activo'))
            ->orderBy('nombre')
            ->get();

        return view('admin.productos.index', compact(
            'productos',
            'categorias',
            'laboratorios',
            'formasFarmaceuticas',
            'presentaciones',
            'sinonimias',
            'busqueda',
            'categoriaId',
            'stock',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $sinonimia = Sinonimia::with('denominacion')->findOrFail($validated['sinonimia_id']);

        $producto = Producto::create([
            ...$this->attributes($validated, $sinonimia),
            ...$this->imageAttributes($request),
        ]);

        return redirect()
            ->route('admin.productos.index')
            ->with('success', 'Producto "'.$producto->nombre_comercial.'" creado correctamente.');
    }

    public function update(Request $request, Producto $producto): RedirectResponse
    {
        $validated = $this->validatedData($request, $producto);
        $sinonimia = Sinonimia::with('denominacion')->findOrFail($validated['sinonimia_id']);

        $producto->update([
            ...$this->attributes($validated, $sinonimia),
            ...$this->imageAttributes($request, $producto),
        ]);

        return redirect()
            ->route('admin.productos.index')
            ->with('success', 'Producto actualizado correctamente.');
    }

    /**
     * Entrega la imagen del producto guardada en la base de datos.
     */
    public function imagen(Producto $producto): Response
    {
        $binaria = $producto->imagen_binaria;

        abort_if($binaria === null, 404);

        return response($binaria, 200, [
            'Content-Type' => $producto->imagen_mime ?: 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function destroy(Producto $producto): RedirectResponse
    {
        if ($producto->imagen && ! str_starts_with($producto->imagen, 'http')) {
            Storage::disk('public')->delete($producto->imagen);
        }

        $producto->delete();

        return redirect()
            ->route('admin.productos.index')
            ->with('success', 'Producto eliminado correctamente.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Producto $producto = null): array
    {
        return $request->validate([
            'sinonimia_id' => [
                'required',
                'integer',
                Rule::exists('sinonimias', 'id')->where(function (Builder $query): void {
                    $query->whereIn('denominacion_id', function (Builder $query): void {
                        $query->select('id')
                            ->from('denominaciones_comunes_internacionales')
                            ->where('estado', 'activo');
                    });
                }),
            ],
            'codigo_producto' => [
                'required',
                'string',
                'max:50',
                Rule::unique('productos', 'codigo_producto')->ignore($producto?->getKey()),
            ],
            'codigo_barra' => ['nullable', 'string', 'max:50'],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'laboratorio_id' => ['nullable', 'integer', 'exists:laboratorios,id'],
            'forma_farmaceutica_id' => [
                'required',
                'integer',
                Rule::exists('formas_farmaceuticas', 'id')->where('estado', 'activo'),
            ],
            'presentacion' => ['nullable', 'exists:presentaciones,nombre'],
            'concentacion' => ['nullable', 'string', 'max:100'],
            'accion_terapeutica' => ['nullable', 'string', 'max:255'],
            'unidad_medida' => ['nullable', 'string', 'max:50'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'usa_receta' => ['nullable', 'boolean'],
            'precio' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'imagen' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function attributes(array $validated, Sinonimia $sinonimia): array
    {
        return [
            'nombre' => $sinonimia->denominacion?->nombre ?? $sinonimia->nombre,
            'nombre_comercial' => $sinonimia->nombre,
            'sinonimia_id' => $sinonimia->getKey(),
            'codigo_producto' => $validated['codigo_producto'],
            'codigo_barra' => $validated['codigo_barra'] ?? null,
            'descripcion' => $validated['descripcion'] ?? null,
            'concentacion' => $validated['concentacion'] ?? null,
            'accion_terapeutica' => $validated['accion_terapeutica'] ?? null,
            'unidad_medida' => $validated['unidad_medida'] ?? null,
            'usa_receta' => (bool) ($validated['usa_receta'] ?? false),
            'precio' => $validated['precio'],
            'stock' => $validated['stock'],
            'categoria_id' => $validated['categoria_id'],
            'laboratorio_id' => $validated['laboratorio_id'] ?? Laboratorio::query()->orderBy('id')->value('id'),
            'forma_farmaceutica_id' => $validated['forma_farmaceutica_id'],
            'presentacion' => $validated['presentacion'] ?? null,
        ];
    }

    /**
     * Guarda la imagen en el disco y también una copia en la base de datos,
     * para que se siga mostrando aunque el servidor borre los archivos.
     *
     * @return array<string, string|null>
     */
    private function imageAttributes(Request $request, ?Producto $producto = null): array
    {
        if (! $request->hasFile('imagen')) {
            return [];
        }

        $archivo = $request->file('imagen');

        if ($archivo === null) {
            return [];
        }

        $contenido = $this->optimizarImagen($archivo);
        $ruta = $archivo->store('productos', 'public');

        if ($producto?->imagen && ! str_starts_with($producto->imagen, 'http')) {
            Storage::disk('public')->delete($producto->imagen);
        }

        return [
            'imagen' => $ruta,
            'imagen_data' => $contenido['data'],
            'imagen_mime' => $contenido['mime'],
        ];
    }

    /**
     * Reduce y comprime la imagen para guardarla como base64 en la base de datos.
     *
     * @return array{data: string, mime: string}
     */
    private function optimizarImagen(UploadedFile $archivo): array
    {
        $original = @file_get_contents($archivo->getRealPath());
        $fuente = $original === false ? false : @imagecreatefromstring($original);

        if ($fuente === false) {
            return [
                'data' => base64_encode($original === false ? '' : $original),
                'mime' => $archivo->getMimeType() ?: 'image/jpeg',
            ];
        }

        $ancho = imagesx($fuente);
        $alto = imagesy($fuente);
        $limite = 900;
        $escala = min(1, $limite / max($ancho, $alto));
        $nuevoAncho = max(1, (int) round($ancho * $escala));
        $nuevoAlto = max(1, (int) round($alto * $escala));

        $lienzo = imagecreatetruecolor($nuevoAncho, $nuevoAlto);
        $blanco = imagecolorallocate($lienzo, 255, 255, 255);
        imagefilledrectangle($lienzo, 0, 0, $nuevoAncho, $nuevoAlto, $blanco);
        imagecopyresampled($lienzo, $fuente, 0, 0, 0, 0, $nuevoAncho, $nuevoAlto, $ancho, $alto);

        ob_start();

        if (function_exists('imagewebp')) {
            imagewebp($lienzo, null, 82);
            $mime = 'image/webp';
        } else {
            imagejpeg($lienzo, null, 84);
            $mime = 'image/jpeg';
        }

        $binaria = ob_get_clean();

        imagedestroy($lienzo);
        imagedestroy($fuente);

        return [
            'data' => base64_encode($binaria === false ? '' : $binaria),
            'mime' => $mime,
        ];
    }
}
