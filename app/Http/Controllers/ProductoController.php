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
            'imagen' => $this->storeImage($request),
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
            'imagen' => $this->storeImage($request, $producto),
        ]);

        return redirect()
            ->route('admin.productos.index')
            ->with('success', 'Producto actualizado correctamente.');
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
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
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

    private function storeImage(Request $request, ?Producto $producto = null): ?string
    {
        if (! $request->hasFile('imagen')) {
            return $producto?->imagen;
        }

        if ($producto?->imagen && ! str_starts_with($producto->imagen, 'http')) {
            Storage::disk('public')->delete($producto->imagen);
        }

        return $request->file('imagen')?->store('productos', 'public');
    }
}
