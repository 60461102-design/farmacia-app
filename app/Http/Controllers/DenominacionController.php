<?php

namespace App\Http\Controllers;

use App\Models\DenominacionComunInternacional;
use App\Models\Sinonimia;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DenominacionController extends Controller
{
    public function index(Request $request): View
    {
        $busqueda = $request->string('buscar')->trim()->toString();
        $sinonimias = Sinonimia::query()
            ->with('denominacion')
            ->when($busqueda !== '', function ($query) use ($busqueda): void {
                $query->where(function ($query) use ($busqueda): void {
                    $query->where('nombre', 'like', "%{$busqueda}%")
                        ->orWhere('descripcion', 'like', "%{$busqueda}%")
                        ->orWhereHas('denominacion', function ($query) use ($busqueda): void {
                            $query->where('nombre', 'like', "%{$busqueda}%");
                        });
                });
            })
            ->orderBy('nombre')
            ->paginate(10)
            ->withQueryString();
        $denominaciones = DenominacionComunInternacional::query()
            ->where('estado', 'activo')
            ->orderBy('nombre')
            ->get();

        return view('admin.sinonimias.index', compact('sinonimias', 'denominaciones', 'busqueda'));
    }

    public function store(Request $request): RedirectResponse
    {
        Sinonimia::create($this->validatedData($request));

        return redirect()->route('admin.sinonimias.index')->with('success', 'Sinonimia creada correctamente.');
    }

    public function update(Request $request, Sinonimia $sinonimia): RedirectResponse
    {
        $sinonimia->update($this->validatedData($request, $sinonimia));

        return redirect()->route('admin.sinonimias.index')->with('success', 'Sinonimia actualizada correctamente.');
    }

    public function destroy(Sinonimia $sinonimia): RedirectResponse
    {
        $sinonimia->delete();

        return redirect()->route('admin.sinonimias.index')->with('success', 'Sinonimia eliminada correctamente.');
    }

    /**
     * @return array{nombre: string, denominacion_id: int, descripcion: string|null}
     */
    private function validatedData(Request $request, ?Sinonimia $sinonimia = null): array
    {
        $nombreRule = Rule::unique('sinonimias', 'nombre')
            ->where(fn ($query) => $query->where('denominacion_id', $request->input('denominacion_id')));

        if ($sinonimia !== null) {
            $nombreRule->ignore($sinonimia);
        }

        return $request->validate([
            'nombre' => ['required', 'string', 'max:255', $nombreRule],
            'denominacion_id' => [
                'required',
                'integer',
                Rule::exists('denominaciones_comunes_internacionales', 'id')
                    ->where('estado', 'activo'),
            ],
            'descripcion' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
