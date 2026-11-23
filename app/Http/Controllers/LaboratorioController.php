<?php

namespace App\Http\Controllers;

use App\Models\Laboratorio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LaboratorioController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->string('buscar')->trim()->toString();
        $laboratorios = Laboratorio::query()
            ->withCount('productos')
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->where(function ($query) use ($busqueda): void {
                    $query->where('nombre', 'like', "%{$busqueda}%")
                        ->orWhere('persona_contacto', 'like', "%{$busqueda}%")
                        ->orWhere('telefono', 'like', "%{$busqueda}%")
                        ->orWhere('email', 'like', "%{$busqueda}%");
                });
            })
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();

        return view('admin.laboratorios.index', compact('laboratorios', 'busqueda'));
    }

    public function store(Request $request): RedirectResponse
    {
        Laboratorio::create($this->validatedData($request));

        return redirect()->route('admin.laboratorios.index')->with('success', 'Laboratorio registrado correctamente.');
    }

    public function update(Request $request, Laboratorio $laboratorio): RedirectResponse
    {
        $laboratorio->update($this->validatedData($request));

        return redirect()->route('admin.laboratorios.index')->with('success', 'Laboratorio actualizado correctamente.');
    }

    public function destroy(Laboratorio $laboratorio): RedirectResponse
    {
        if ($laboratorio->productos()->exists()) {
            return redirect()->route('admin.laboratorios.index')
                ->with('error', 'No se puede eliminar un laboratorio asociado a productos.');
        }

        $laboratorio->delete();

        return redirect()->route('admin.laboratorios.index')->with('success', 'Laboratorio eliminado correctamente.');
    }

    /**
     * @return array{nombre: string, persona_contacto: ?string, telefono: ?string, email: ?string, direccion: ?string, estado: string}
     */
    private function validatedData(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'persona_contacto' => ['nullable', 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'estado' => ['required', 'in:activo,inactivo'],
        ]);
    }
}
