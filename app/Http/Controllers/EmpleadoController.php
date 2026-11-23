<?php

namespace App\Http\Controllers;

use App\Models\Empleado;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class EmpleadoController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.empleados.index', [
            'empleados' => Empleado::query()
                ->with(['usuario:id,name,email', 'sucursal:id,nombre'])
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('nombres', 'like', '%'.$search.'%')
                            ->orWhere('apellidos', 'like', '%'.$search.'%')
                            ->orWhere('numero_doc', 'like', '%'.$search.'%')
                            ->orWhereHas('usuario', function ($query) use ($search): void {
                                $query->where('name', 'like', '%'.$search.'%')
                                    ->orWhere('email', 'like', '%'.$search.'%');
                            })
                            ->orWhereHas('sucursal', function ($query) use ($search): void {
                                $query->where('nombre', 'like', '%'.$search.'%');
                            });
                    });
                })
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->paginate(10)
                ->withQueryString(),
            'sucursales' => Sucursal::query()->orderBy('nombre')->get(['id', 'nombre']),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatedData($request);
        $avatar = $request->file('avatar');

        if ($avatar !== null) {
            $avatarPath = $avatar->store('empleados', 'public');

            if (! is_string($avatarPath)) {
                throw new RuntimeException('No se pudo guardar el avatar del empleado.');
            }

            $validated['avatar'] = $avatarPath;
        }

        DB::transaction(function () use ($validated): void {
            $usuario = User::create([
                'name' => trim($validated['nombres'].' '.$validated['apellidos']),
                'email' => $validated['email'],
                'password' => $validated['numero_doc'],
            ]);
            $usuario->assignRole('Empleado');

            unset($validated['email']);
            $validated['usuario_id'] = $usuario->id;

            Empleado::create($validated);
        });

        return redirect()
            ->route('admin.empleados.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Empleado creado correctamente.');
    }

    public function update(Request $request, Empleado $empleado): RedirectResponse
    {
        $validated = $this->validatedData($request, $empleado);
        $avatar = $request->file('avatar');
        $previousAvatar = $empleado->avatar;

        if ($avatar !== null) {
            $avatarPath = $avatar->store('empleados', 'public');

            if (! is_string($avatarPath)) {
                throw new RuntimeException('No se pudo guardar el avatar del empleado.');
            }

            $validated['avatar'] = $avatarPath;
        }

        DB::transaction(function () use ($empleado, $validated): void {
            $usuario = $empleado->usuario;
            $attributes = [
                'name' => trim($validated['nombres'].' '.$validated['apellidos']),
                'email' => $validated['email'],
            ];

            if ($empleado->numero_doc !== $validated['numero_doc']) {
                $attributes['password'] = $validated['numero_doc'];
            }

            $usuario->update($attributes);
            $usuario->assignRole('Empleado');

            unset($validated['email']);
            $empleado->update($validated);
        });

        if ($avatar !== null && $previousAvatar !== null && Storage::disk('public')->exists($previousAvatar)) {
            if (! Storage::disk('public')->delete($previousAvatar)) {
                throw new RuntimeException('No se pudo eliminar el avatar anterior del empleado.');
            }
        }

        return redirect()
            ->route('admin.empleados.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Empleado actualizado correctamente.');
    }

    public function destroy(Request $request, Empleado $empleado): RedirectResponse
    {
        $avatar = $empleado->avatar;
        $empleado->delete();

        if ($avatar !== null && Storage::disk('public')->exists($avatar)) {
            if (! Storage::disk('public')->delete($avatar)) {
                throw new RuntimeException('No se pudo eliminar el avatar del empleado.');
            }
        }

        return redirect()
            ->route('admin.empleados.index', array_filter(['search' => $request->input('search')]))
            ->with('success', 'Empleado eliminado correctamente.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedData(Request $request, ?Empleado $empleado = null): array
    {
        return $request->validate([
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($empleado?->usuario_id),
            ],
            'sucursal_id' => ['required', 'integer', Rule::exists('sucursales', 'id')],
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'tipo_doc' => ['required', Rule::in(['CI', 'DNI', 'RUC', 'PASAPORTE', 'OTRO'])],
            'numero_doc' => [
                'required',
                'string',
                'max:50',
                Rule::unique('empleados', 'numero_doc')->ignore($empleado?->getKey()),
            ],
            'telefono' => ['required', 'string', 'max:50'],
            'direccion' => ['required', 'string'],
            'profesion' => ['required', 'string', 'max:150'],
            'fecha_nacimiento' => ['required', 'date'],
            'genero' => ['required', Rule::in(['M', 'F'])],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ], [], [
            'email' => 'correo electrónico',
            'sucursal_id' => 'sucursal',
            'nombres' => 'nombres',
            'apellidos' => 'apellidos',
            'tipo_doc' => 'tipo de documento',
            'numero_doc' => 'número de documento',
            'telefono' => 'teléfono',
            'direccion' => 'dirección',
            'profesion' => 'profesión',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'genero' => 'género',
            'avatar' => 'fotografía',
            'estado' => 'estado',
        ]);
    }
}
