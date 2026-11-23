<?php

namespace App\Http\Controllers;

use App\Models\Presentacion;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PresentacionController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->string('buscar')->trim()->toString();
        $presentaciones = Presentacion::query()
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->where('nombre', 'like', "%{$busqueda}%")
                    ->orWhere('descripcion', 'like', "%{$busqueda}%");
            })
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        $productosPorPresentacion = Producto::query()
            ->selectRaw('presentacion, COUNT(*) as total')
            ->whereNotNull('presentacion')
            ->groupBy('presentacion')
            ->pluck('total', 'presentacion');

        return view('admin.presentaciones.index', compact('presentaciones', 'productosPorPresentacion', 'busqueda'));
    }

    public function store(Request $request): RedirectResponse
    {
        Presentacion::create($this->validatedData($request));

        return redirect()->route('admin.presentaciones.index')->with('success', 'Presentación registrada correctamente.');
    }

    public function update(Request $request, Presentacion $presentacion): RedirectResponse
    {
        $validatedData = $this->validatedData($request, $presentacion);

        DB::transaction(function () use ($presentacion, $validatedData): void {
            if ($presentacion->nombre !== $validatedData['nombre']) {
                Producto::where('presentacion', $presentacion->nombre)
                    ->update(['presentacion' => $validatedData['nombre']]);
            }

            $presentacion->update($validatedData);
        });

        return redirect()->route('admin.presentaciones.index')->with('success', 'Presentación actualizada correctamente.');
    }

    public function destroy(Presentacion $presentacion): RedirectResponse
    {
        if (Producto::where('presentacion', $presentacion->nombre)->exists()) {
            return redirect()->route('admin.presentaciones.index')
                ->with('error', 'No se puede eliminar una presentación usada por productos.');
        }

        $presentacion->delete();

        return redirect()->route('admin.presentaciones.index')->with('success', 'Presentación eliminada correctamente.');
    }

    /**
     * @return array{nombre: string, descripcion: ?string, estado: string}
     */
    private function validatedData(Request $request, ?Presentacion $presentacion = null): array
    {
        $nombreRule = Rule::unique('presentaciones', 'nombre');

        if ($presentacion !== null) {
            $nombreRule->ignore($presentacion);
        }

        return $request->validate([
            'nombre' => ['required', 'string', 'max:100', $nombreRule],
            'descripcion' => ['nullable', 'string'],
            'estado' => ['required', 'in:activo,inactivo'],
        ]);
    }
}
