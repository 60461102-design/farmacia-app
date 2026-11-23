<?php

namespace App\Http\Controllers;

use App\Models\DenominacionComunInternacional;
use App\Models\Producto;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DenominacionComunInternacionalController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->string('buscar')->trim()->toString();
        $denominaciones = DenominacionComunInternacional::query()
            ->withCount('sinonimias')
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->where(function ($query) use ($busqueda): void {
                    $query->where('nombre', 'like', "%{$busqueda}%")
                        ->orWhere('descripcion', 'like', "%{$busqueda}%")
                        ->orWhereHas('sinonimias', function ($query) use ($busqueda): void {
                            $query->where('nombre', 'like', "%{$busqueda}%");
                        });
                });
            })
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();
        $productosPorDenominacion = Producto::query()
            ->join('sinonimias', function (JoinClause $join): void {
                $join->on('productos.sinonimia_id', '=', 'sinonimias.id')
                    ->orOn('sinonimias.producto_id', '=', 'productos.id');
            })
            ->select('sinonimias.denominacion_id')
            ->selectRaw('COUNT(DISTINCT productos.id) as total')
            ->whereNotNull('sinonimias.denominacion_id')
            ->groupBy('sinonimias.denominacion_id')
            ->pluck('total', 'sinonimias.denominacion_id');

        return view('admin.denominaciones.index', compact('denominaciones', 'productosPorDenominacion', 'busqueda'));
    }

    public function store(Request $request): RedirectResponse
    {
        DenominacionComunInternacional::create($this->validatedData($request));

        return redirect()->route('admin.denominaciones.index')->with('success', 'Denominación DCI registrada correctamente.');
    }

    public function update(Request $request, DenominacionComunInternacional $denominacion): RedirectResponse
    {
        $denominacion->update($this->validatedData($request));

        return redirect()->route('admin.denominaciones.index')->with('success', 'Denominación DCI actualizada correctamente.');
    }

    public function destroy(DenominacionComunInternacional $denominacion): RedirectResponse
    {
        if ($denominacion->sinonimias()->exists()) {
            return redirect()->route('admin.denominaciones.index')
                ->with('error', 'No se puede eliminar una denominación que tiene sinonimias asociadas.');
        }

        $denominacion->delete();

        return redirect()->route('admin.denominaciones.index')->with('success', 'Denominación DCI eliminada correctamente.');
    }

    /**
     * @return array{nombre: string, descripcion: ?string, estado: string}
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'estado' => ['required', 'in:activo,inactivo'],
        ]);
    }
}
