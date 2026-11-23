<?php

namespace App\Http\Controllers;

use App\Models\Ajuste;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use UnexpectedValueException;

class AjusteController extends Controller
{ 
    public function index(): View
    {
        return view('admin.ajustes.index', [
            'ajuste' => Ajuste::query()->first(),
            'divisas' => $this->divisas(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $divisas = $this->divisas();

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'direccion' => ['required', 'string', 'max:255'],
            'telefono' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'divisa' => ['required', 'string', Rule::in(array_keys($divisas))],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'web' => ['nullable', 'string', 'max:255'],
        ]);

        $ajuste = Ajuste::query()->firstOrNew();
        $logoAnterior = $ajuste->logo;
        $logoSubido = $request->file('logo');

        if ($logoSubido !== null) {
            $rutaLogo = $logoSubido->store('ajustes', 'public');

            if (! is_string($rutaLogo)) {
                throw new RuntimeException('No se pudo guardar el logo.');
            }

            $validated['logo'] = $rutaLogo;
        }

        $ajuste->fill($validated);
        $ajuste->save();

        if ($logoSubido !== null && $logoAnterior !== null && Storage::disk('public')->exists($logoAnterior)) {
            if (! Storage::disk('public')->delete($logoAnterior)) {
                throw new RuntimeException('No se pudo eliminar el logo anterior.');
            }
        }

        return redirect()
            ->route('admin.ajustes.index')
            ->with('success', 'Ajustes guardados correctamente.');
    }

    /**
     * @return array<string, array{symbol: string, name: string}>
     */
    private function divisas(): array
    {
        $path = public_path('assets/divisas.json');
        $contenido = file_get_contents($path);

        if ($contenido === false) {
            throw new RuntimeException('No se pudo leer el archivo de divisas.');
        }

        $divisas = json_decode($contenido, true, flags: JSON_THROW_ON_ERROR);

        if (! is_array($divisas) || $divisas === []) {
            throw new UnexpectedValueException('El archivo de divisas no contiene opciones válidas.');
        }

        return $divisas;
    }
}
