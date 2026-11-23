<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\FormaFarmaceutica;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Sinonimia;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductoController extends Controller
{
    public function index()
    {
        $productos = Producto::with(['categoria', 'sinonimia.denominacion'])->get();
        $categorias = Categoria::all();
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
            'formasFarmaceuticas',
            'presentaciones',
            'sinonimias',
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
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
            'codigo_producto' => ['required', 'string', 'max:50', 'unique:productos,codigo_producto'],
            'codigo_barra' => ['nullable', 'string', 'max:50'],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'forma_farmaceutica_id' => [
                'required',
                'integer',
                Rule::exists('formas_farmaceuticas', 'id')->where('estado', 'activo'),
            ],
            'presentacion' => ['nullable', 'exists:presentaciones,nombre'],
            'precio' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);
        $sinonimia = Sinonimia::with('denominacion')->findOrFail($validated['sinonimia_id']);

        Producto::create([
            'nombre' => $sinonimia->denominacion->nombre,
            'nombre_comercial' => $sinonimia->nombre,
            'sinonimia_id' => $sinonimia->id,
            'codigo_producto' => $validated['codigo_producto'],
            'codigo_barra' => $validated['codigo_barra'] ?? null,
            'precio' => $validated['precio'],
            'stock' => $validated['stock'],
            'categoria_id' => $validated['categoria_id'],
            'laboratorio_id' => 1,
            'forma_farmaceutica_id' => $validated['forma_farmaceutica_id'],
            'presentacion' => $validated['presentacion'] ?? null,
        ]);

        return redirect()->route('admin.productos.index')->with('success', 'Producto creado.');
    }
}
