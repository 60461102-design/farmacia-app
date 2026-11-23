<?php

namespace App\Http\Controllers;

use App\Models\FormaFarmaceutica;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FormaFarmaceuticaController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->string('buscar')->trim()->toString();
        $formas = FormaFarmaceutica::query()
            ->withCount('productos')
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->where('nombre', 'like', "%{$busqueda}%")
                    ->orWhere('codigo', 'like', "%{$busqueda}%");
            })
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('admin.formas-farmaceuticas.index', compact('formas', 'busqueda'));
    }

    public function store(Request $request): RedirectResponse
    {
        FormaFarmaceutica::create($this->validatedData($request));

        return redirect()->route('admin.formas.index')->with('success', 'Forma farmacéutica registrada correctamente.');
    }

    public function update(Request $request, FormaFarmaceutica $forma): RedirectResponse
    {
        $forma->update($this->validatedData($request));

        return redirect()->route('admin.formas.index')->with('success', 'Forma farmacéutica actualizada correctamente.');
    }

    public function destroy(FormaFarmaceutica $forma): RedirectResponse
    {
        if ($forma->productos()->exists()) {
            return redirect()->route('admin.formas.index')
                ->with('error', 'No se puede eliminar una forma farmacéutica asociada a productos.');
        }

        $forma->delete();

        return redirect()->route('admin.formas.index')->with('success', 'Forma farmacéutica eliminada correctamente.');
    }

    /**
     * @return array{codigo: ?string, nombre: string, descripcion: ?string, estado: string}
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'codigo' => ['nullable', 'string', 'max:30'],
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string'],
            'estado' => ['required', 'in:activo,inactivo'],
        ]);
    }
}
