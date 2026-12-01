<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\DenominacionComunInternacional;
use App\Models\Empleado;
use App\Models\FormaFarmaceutica;
use App\Models\Laboratorio;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Sinonimia;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CatalogTransferController extends Controller
{
    /**
     * Etiquetas legibles de cada módulo disponible.
     *
     * @var array<string, string>
     */
    private const LABELS = [
        'categorias' => 'categorías',
        'laboratorios' => 'laboratorios',
        'presentaciones' => 'presentaciones',
        'formas-farmaceuticas' => 'formas farmacéuticas',
        'denominaciones' => 'denominaciones DCI',
        'sinonimias' => 'sinonimias',
        'productos' => 'productos',
        'empleados' => 'empleados',
        'sucursales' => 'sucursales',
        'usuarios' => 'usuarios',
        'roles' => 'roles',
    ];

    public function export(string $modulo): StreamedResponse
    {
        $this->label($modulo);
        [$headers, $rows] = $this->exportData($modulo);
        $filename = 'farmacia-'.$modulo.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ';');

            foreach ($rows as $row) {
                fputcsv($handle, array_map(fn ($value): string => $this->stringify($value), $row), ';');
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request, string $modulo): RedirectResponse
    {
        $label = $this->label($modulo);

        $request->validate([
            'archivo' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [], ['archivo' => 'archivo CSV']);

        $rows = $this->readCsv((string) $request->file('archivo')?->getRealPath());

        if ($rows === []) {
            return back()->with('error', 'El archivo está vacío o no contiene filas de datos.');
        }

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errores = [];

        DB::beginTransaction();

        try {
            foreach ($rows as $index => $row) {
                try {
                    $result = $this->importRow($modulo, $row);

                    if ($result === 'created') {
                        $created++;
                    } elseif ($result === 'updated') {
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } catch (Throwable $exception) {
                    $skipped++;
                    $errores[] = 'Fila '.($index + 2).': '.$exception->getMessage();
                }
            }

            DB::commit();
        } catch (Throwable $exception) {
            DB::rollBack();

            return back()->with('error', 'No se pudo importar '.$label.': '.$exception->getMessage());
        }

        $mensaje = 'Importación de '.$label.': '.$created.' creados, '.$updated.' actualizados, '.$skipped.' omitidos.';

        if ($errores !== []) {
            return back()
                ->with('success', $mensaje)
                ->with('import_errors', array_slice($errores, 0, 12));
        }

        return back()->with('success', $mensaje);
    }

    private function label(string $modulo): string
    {
        if (! array_key_exists($modulo, self::LABELS)) {
            abort(404, 'Módulo de importación no válido.');
        }

        return self::LABELS[$modulo];
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, mixed>>}
     */
    private function exportData(string $modulo): array
    {
        return match ($modulo) {
            'categorias' => [
                ['nombre', 'descripcion'],
                Categoria::query()->orderBy('nombre')->get()
                    ->map(fn (Categoria $categoria): array => [$categoria->nombre, $categoria->descripcion])
                    ->all(),
            ],
            'laboratorios' => [
                ['nombre', 'persona_contacto', 'telefono', 'email', 'direccion', 'estado'],
                Laboratorio::query()->orderBy('nombre')->get()
                    ->map(fn (Laboratorio $laboratorio): array => [
                        $laboratorio->nombre,
                        $laboratorio->persona_contacto,
                        $laboratorio->telefono,
                        $laboratorio->email,
                        $laboratorio->direccion,
                        $laboratorio->estado,
                    ])
                    ->all(),
            ],
            'presentaciones' => [
                ['nombre', 'descripcion', 'estado'],
                Presentacion::query()->orderBy('nombre')->get()
                    ->map(fn (Presentacion $presentacion): array => [
                        $presentacion->nombre,
                        $presentacion->descripcion,
                        $presentacion->estado,
                    ])
                    ->all(),
            ],
            'formas-farmaceuticas' => [
                ['codigo', 'nombre', 'descripcion', 'estado'],
                FormaFarmaceutica::query()->orderBy('nombre')->get()
                    ->map(fn (FormaFarmaceutica $forma): array => [
                        $forma->codigo,
                        $forma->nombre,
                        $forma->descripcion,
                        $forma->estado,
                    ])
                    ->all(),
            ],
            'denominaciones' => [
                ['nombre', 'descripcion', 'estado'],
                DenominacionComunInternacional::query()->orderBy('nombre')->get()
                    ->map(fn (DenominacionComunInternacional $denominacion): array => [
                        $denominacion->nombre,
                        $denominacion->descripcion,
                        $denominacion->estado,
                    ])
                    ->all(),
            ],
            'sinonimias' => [
                ['nombre', 'denominacion', 'descripcion'],
                Sinonimia::query()->with('denominacion')->orderBy('nombre')->get()
                    ->map(fn (Sinonimia $sinonimia): array => [
                        $sinonimia->nombre,
                        $sinonimia->denominacion?->nombre,
                        $sinonimia->descripcion,
                    ])
                    ->all(),
            ],
            'productos' => [
                [
                    'codigo_producto', 'codigo_barra', 'nombre', 'nombre_comercial', 'descripcion',
                    'categoria', 'laboratorio', 'forma_farmaceutica', 'sinonimia',
                    'presentacion', 'concentacion', 'accion_terapeutica', 'unidad_medida',
                    'usa_receta', 'precio', 'stock', 'imagen',
                ],
                Producto::query()->with(['categoria', 'sinonimia.denominacion', 'laboratorio', 'formaFarmaceutica'])
                    ->orderBy('id')
                    ->get()
                    ->map(fn (Producto $producto): array => [
                        $producto->codigo_producto,
                        $producto->codigo_barra,
                        $producto->nombre,
                        $producto->nombre_comercial,
                        $producto->descripcion,
                        $producto->categoria?->nombre,
                        $producto->laboratorio?->nombre,
                        $producto->formaFarmaceutica?->nombre,
                        $producto->sinonimia?->nombre,
                        $producto->presentacion,
                        $producto->concentacion,
                        $producto->accion_terapeutica,
                        $producto->unidad_medida,
                        $producto->usa_receta ? 1 : 0,
                        $producto->precio,
                        $producto->stock,
                        $producto->imagen,
                    ])
                    ->all(),
            ],
            'empleados' => [
                [
                    'nombres', 'apellidos', 'email', 'tipo_doc', 'numero_doc', 'telefono',
                    'direccion', 'profesion', 'fecha_nacimiento', 'genero', 'sucursal', 'estado',
                ],
                Empleado::query()->with(['usuario', 'sucursal'])->orderBy('apellidos')->get()
                    ->map(fn (Empleado $empleado): array => [
                        $empleado->nombres,
                        $empleado->apellidos,
                        $empleado->usuario?->email,
                        $empleado->tipo_doc,
                        $empleado->numero_doc,
                        $empleado->telefono,
                        $empleado->direccion,
                        $empleado->profesion,
                        $empleado->fecha_nacimiento,
                        $empleado->genero,
                        $empleado->sucursal?->nombre,
                        $empleado->estado,
                    ])
                    ->all(),
            ],
            'sucursales' => [
                ['nombre', 'direccion', 'telefono', 'estado'],
                Sucursal::query()->orderBy('nombre')->get()
                    ->map(fn (Sucursal $sucursal): array => [
                        $sucursal->nombre,
                        $sucursal->direccion,
                        $sucursal->telefono,
                        $sucursal->estado ? 1 : 0,
                    ])
                    ->all(),
            ],
            'usuarios' => [
                ['name', 'email', 'password', 'role'],
                User::query()->with('roles')->orderBy('name')->get()
                    ->map(fn (User $user): array => [
                        $user->name,
                        $user->email,
                        '',
                        $user->roles->pluck('name')->implode('|'),
                    ])
                    ->all(),
            ],
            'roles' => [
                ['name', 'permissions'],
                Role::query()->where('guard_name', 'web')->with('permissions')->orderBy('name')->get()
                    ->map(fn (Role $role): array => [
                        $role->name,
                        $role->permissions->pluck('name')->implode('|'),
                    ])
                    ->all(),
            ],
        };
    }

    /**
     * @param  array<string, mixed>  $row
     * @return string created|updated|skipped
     */
    private function importRow(string $modulo, array $row): string
    {
        return match ($modulo) {
            'categorias' => $this->importCategoria($row),
            'laboratorios' => $this->importLaboratorio($row),
            'presentaciones' => $this->importPresentacion($row),
            'formas-farmaceuticas' => $this->importForma($row),
            'denominaciones' => $this->importDenominacion($row),
            'sinonimias' => $this->importSinonimia($row),
            'productos' => $this->importProducto($row),
            'empleados' => $this->importEmpleado($row),
            'sucursales' => $this->importSucursal($row),
            'usuarios' => $this->importUsuario($row),
            'roles' => $this->importRol($row),
        };
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importCategoria(array $row): string
    {
        $nombre = $this->required($row, 'nombre');

        $categoria = Categoria::query()->firstOrCreate(
            ['nombre' => $nombre],
            ['descripcion' => $this->value($row, 'descripcion')],
        );

        if (! $categoria->wasRecentlyCreated) {
            $categoria->fill(['descripcion' => $this->value($row, 'descripcion')])->save();

            return 'updated';
        }

        return 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importLaboratorio(array $row): string
    {
        $nombre = $this->required($row, 'nombre');
        $attributes = [
            'persona_contacto' => $this->value($row, 'persona_contacto'),
            'telefono' => $this->value($row, 'telefono'),
            'email' => $this->value($row, 'email'),
            'direccion' => $this->value($row, 'direccion'),
            'estado' => $this->estado($this->value($row, 'estado')),
        ];

        $laboratorio = Laboratorio::query()->firstOrNew(['nombre' => $nombre]);
        $exists = $laboratorio->exists;
        $laboratorio->fill($attributes)->save();

        return $exists ? 'updated' : 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importPresentacion(array $row): string
    {
        $nombre = $this->required($row, 'nombre');
        $attributes = [
            'descripcion' => $this->value($row, 'descripcion'),
            'estado' => $this->estado($this->value($row, 'estado')),
        ];

        $presentacion = Presentacion::query()->firstOrNew(['nombre' => $nombre]);
        $exists = $presentacion->exists;
        $presentacion->fill($attributes)->save();

        return $exists ? 'updated' : 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importForma(array $row): string
    {
        $nombre = $this->required($row, 'nombre');
        $attributes = [
            'codigo' => $this->value($row, 'codigo'),
            'descripcion' => $this->value($row, 'descripcion'),
            'estado' => $this->estado($this->value($row, 'estado')),
        ];

        $forma = FormaFarmaceutica::query()->firstOrNew(['nombre' => $nombre]);
        $exists = $forma->exists;
        $forma->fill($attributes)->save();

        return $exists ? 'updated' : 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importDenominacion(array $row): string
    {
        $nombre = $this->required($row, 'nombre');
        $attributes = [
            'descripcion' => $this->value($row, 'descripcion'),
            'estado' => $this->estado($this->value($row, 'estado')),
        ];

        $denominacion = DenominacionComunInternacional::query()->firstOrNew(['nombre' => $nombre]);
        $exists = $denominacion->exists;
        $denominacion->fill($attributes)->save();

        return $exists ? 'updated' : 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importSinonimia(array $row): string
    {
        $nombre = $this->required($row, 'nombre');
        $denominacion = $this->resolveModel(
            DenominacionComunInternacional::class,
            $this->value($row, 'denominacion') ?? $this->value($row, 'denominacion_id'),
            'nombre',
            'denominación DCI',
        );

        $sinonimia = Sinonimia::query()->firstOrNew([
            'nombre' => $nombre,
            'denominacion_id' => $denominacion->getKey(),
        ]);
        $exists = $sinonimia->exists;
        $sinonimia->fill(['descripcion' => $this->value($row, 'descripcion')])->save();

        return $exists ? 'updated' : 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importProducto(array $row): string
    {
        $codigo = $this->required($row, 'codigo_producto');
        $categoria = $this->resolveModel(Categoria::class, $this->value($row, 'categoria') ?? $this->value($row, 'categoria_id'), 'nombre', 'categoría');
        $forma = $this->resolveModel(FormaFarmaceutica::class, $this->value($row, 'forma_farmaceutica') ?? $this->value($row, 'forma_farmaceutica_id'), 'nombre', 'forma farmacéutica');
        $laboratorio = $this->resolveOptionalModel(Laboratorio::class, $this->value($row, 'laboratorio') ?? $this->value($row, 'laboratorio_id'), 'nombre');

        if (! $laboratorio instanceof Laboratorio) {
            $laboratorio = Laboratorio::query()->orderBy('id')->first();

            if (! $laboratorio instanceof Laboratorio) {
                throw new RuntimeException('No hay laboratorios registrados. Crea al menos uno antes de importar productos.');
            }
        }

        $sinonimia = $this->resolveOptionalModel(Sinonimia::class, $this->value($row, 'sinonimia') ?? $this->value($row, 'sinonimia_id'), 'nombre');

        if (! $sinonimia instanceof Sinonimia) {
            throw new RuntimeException('No existe la sinonimia "'.$this->value($row, 'sinonimia').'".');
        }

        $producto = Producto::query()->firstOrNew(['codigo_producto' => $codigo]);
        $exists = $producto->exists;

        $atributos = [
            'codigo_barra' => $this->value($row, 'codigo_barra'),
            'nombre' => $this->value($row, 'nombre') ?: $sinonimia->denominacion?->nombre,
            'nombre_comercial' => $this->value($row, 'nombre_comercial') ?: $sinonimia->nombre,
            'descripcion' => $this->value($row, 'descripcion'),
            'categoria_id' => $categoria->getKey(),
            'laboratorio_id' => $laboratorio->getKey(),
            'forma_farmaceutica_id' => $forma->getKey(),
            'sinonimia_id' => $sinonimia->getKey(),
            'presentacion' => $this->value($row, 'presentacion'),
            'concentacion' => $this->value($row, 'concentacion'),
            'accion_terapeutica' => $this->value($row, 'accion_terapeutica'),
            'unidad_medida' => $this->value($row, 'unidad_medida'),
            'usa_receta' => $this->boolean($this->value($row, 'usa_receta')),
            'precio' => (float) ($this->value($row, 'precio') ?? 0),
            'stock' => (int) ($this->value($row, 'stock') ?? 0),
            'imagen' => $this->value($row, 'imagen'),
        ];

        if ($atributos['nombre'] === null || $atributos['nombre'] === '') {
            throw new RuntimeException('El producto necesita un nombre genérico o una sinonimia válida.');
        }

        $producto->fill($atributos)->save();

        return $exists ? 'updated' : 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importEmpleado(array $row): string
    {
        $email = $this->required($row, 'email');
        $numeroDoc = $this->required($row, 'numero_doc');
        $sucursal = $this->resolveModel(Sucursal::class, $this->value($row, 'sucursal') ?? $this->value($row, 'sucursal_id'), 'nombre', 'sucursal');

        Validator::make($row, [
            'nombres' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'tipo_doc' => ['required', 'in:CI,DNI,RUC,PASAPORTE,OTRO'],
            'genero' => ['required', 'in:M,F'],
            'fecha_nacimiento' => ['required', 'date'],
            'telefono' => ['required', 'string', 'max:50'],
            'direccion' => ['required', 'string'],
            'profesion' => ['required', 'string', 'max:150'],
        ])->validate();

        $empleado = Empleado::query()->where('numero_doc', $numeroDoc)->first();

        if ($empleado instanceof Empleado) {
            $usuario = $empleado->usuario ?? User::query()->where('email', $email)->first();

            if ($usuario instanceof User) {
                $usuario->update([
                    'name' => trim($this->required($row, 'nombres').' '.$this->required($row, 'apellidos')),
                    'email' => $email,
                ]);
            }

            $empleado->update([
                'sucursal_id' => $sucursal->getKey(),
                'nombres' => $this->required($row, 'nombres'),
                'apellidos' => $this->required($row, 'apellidos'),
                'tipo_doc' => $this->required($row, 'tipo_doc'),
                'telefono' => $this->required($row, 'telefono'),
                'direccion' => $this->required($row, 'direccion'),
                'profesion' => $this->required($row, 'profesion'),
                'fecha_nacimiento' => $this->required($row, 'fecha_nacimiento'),
                'genero' => $this->required($row, 'genero'),
                'estado' => $this->estado($this->value($row, 'estado')),
            ]);

            return 'updated';
        }

        DB::transaction(function () use ($row, $email, $numeroDoc, $sucursal): void {
            $usuario = User::query()->firstOrCreate(
                ['email' => $email],
                [
                    'name' => trim($this->required($row, 'nombres').' '.$this->required($row, 'apellidos')),
                    'password' => $numeroDoc,
                ],
            );

            Role::findOrCreate('Empleado', 'web');
            $usuario->syncRoles(['Empleado']);

            Empleado::create([
                'usuario_id' => $usuario->getKey(),
                'sucursal_id' => $sucursal->getKey(),
                'nombres' => $this->required($row, 'nombres'),
                'apellidos' => $this->required($row, 'apellidos'),
                'tipo_doc' => $this->required($row, 'tipo_doc'),
                'numero_doc' => $numeroDoc,
                'telefono' => $this->required($row, 'telefono'),
                'direccion' => $this->required($row, 'direccion'),
                'profesion' => $this->required($row, 'profesion'),
                'fecha_nacimiento' => $this->required($row, 'fecha_nacimiento'),
                'genero' => $this->required($row, 'genero'),
                'estado' => $this->estado($this->value($row, 'estado')),
            ]);
        });

        return 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importSucursal(array $row): string
    {
        $nombre = $this->required($row, 'nombre');
        $attributes = [
            'direccion' => $this->required($row, 'direccion'),
            'telefono' => $this->value($row, 'telefono'),
            'estado' => $this->boolean($this->value($row, 'estado'), true),
        ];

        $sucursal = Sucursal::query()->firstOrNew(['nombre' => $nombre]);
        $exists = $sucursal->exists;
        $sucursal->fill($attributes)->save();

        return $exists ? 'updated' : 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importUsuario(array $row): string
    {
        $email = $this->required($row, 'email');
        $roleName = $this->value($row, 'role');
        $role = null;

        if ($roleName !== null) {
            $role = Role::query()->where('guard_name', 'web')->where('name', $roleName)->first();

            if (! $role instanceof Role) {
                throw new RuntimeException('No existe el rol "'.$roleName.'".');
            }
        }

        $usuario = User::query()->firstOrNew(['email' => $email]);
        $exists = $usuario->exists;
        $usuario->name = $this->required($row, 'name');

        if (! $exists) {
            $usuario->password = $this->value($row, 'password') ?: Str::random(16);
        } elseif ($this->value($row, 'password')) {
            $usuario->password = $this->value($row, 'password');
        }

        $usuario->save();

        if ($role instanceof Role) {
            $usuario->syncRoles([$role]);
        }

        return $exists ? 'updated' : 'created';
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importRol(array $row): string
    {
        $nombre = $this->required($row, 'name');
        $role = Role::query()->firstOrNew(['name' => $nombre, 'guard_name' => 'web']);
        $exists = $role->exists;
        $role->save();

        $permisos = $this->splitList($this->value($row, 'permissions'));

        if ($permisos !== []) {
            $ids = Permission::query()
                ->where('guard_name', 'web')
                ->whereIn('name', $permisos)
                ->pluck('name')
                ->all();

            $role->syncPermissions($ids);
        }

        return $exists ? 'updated' : 'created';
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function readCsv(string $path): array
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return [];
        }

        $firstLine = fgets($handle);

        if ($firstLine === false) {
            fclose($handle);

            return [];
        }

        $firstLine = $this->stripBom($firstLine);
        $delimiter = $this->detectDelimiter($firstLine);
        rewind($handle);

        $headers = fgetcsv($handle, 0, $delimiter);

        if ($headers === false) {
            fclose($handle);

            return [];
        }

        $headers = array_values(array_filter(
            array_map(fn ($header): string => $this->normalizeHeader((string) $header), $headers),
            fn (string $header): bool => $header !== '',
        ));

        $rows = [];

        while (($values = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count(array_filter($values, fn ($value): bool => trim((string) $value) !== '')) === 0) {
                continue;
            }

            $row = [];

            foreach ($headers as $index => $header) {
                $row[$header] = isset($values[$index]) ? trim((string) $values[$index]) : '';
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    private function stripBom(string $value): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
    }

    private function detectDelimiter(string $line): string
    {
        $semicolons = substr_count($line, ';');
        $commas = substr_count($line, ',');
        $tabs = substr_count($line, "\t");

        if ($tabs > $semicolons && $tabs > $commas) {
            return "\t";
        }

        return $semicolons >= $commas ? ';' : ',';
    }

    private function normalizeHeader(string $value): string
    {
        return (string) Str::of($this->stripBom($value))
            ->trim()
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_');
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function required(array $row, string $key): string
    {
        $value = $this->value($row, $key);

        if ($value === null || $value === '') {
            throw new RuntimeException('Falta el campo obligatorio "'.$key.'".');
        }

        return $value;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function value(array $row, string $key): ?string
    {
        $value = $row[$key] ?? null;

        if (is_array($value)) {
            return implode('|', $value);
        }

        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function estado(?string $value): string
    {
        $normalized = mb_strtolower(trim((string) $value));

        return in_array($normalized, ['inactivo', 'inactiva', '0', 'false', 'no'], true)
            ? 'inactivo'
            : 'activo';
    }

    private function boolean(?string $value, bool $default = false): bool
    {
        $normalized = mb_strtolower(trim((string) $value));

        if ($normalized === '') {
            return $default;
        }

        return in_array($normalized, ['1', 'true', 'si', 'sí', 'yes', 'activo', 'activa'], true);
    }

    /**
     * @return array<int, string>
     */
    private function splitList(?string $value): array
    {
        if ($value === null || trim($value) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', preg_split('/[|,]+/', $value) ?: [])));
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function resolveModel(string $modelClass, ?string $value, string $column, string $label): Model
    {
        $model = $this->resolveOptionalModel($modelClass, $value, $column);

        if (! $model instanceof Model) {
            throw new RuntimeException('Falta o no existe '.$label.' "'.(string) $value.'".');
        }

        return $model;
    }

    /**
     * @param  class-string<Model>  $modelClass
     */
    private function resolveOptionalModel(string $modelClass, ?string $value, string $column): ?Model
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        if (ctype_digit($value)) {
            $model = $modelClass::query()->find((int) $value);

            if ($model instanceof Model) {
                return $model;
            }
        }

        $model = $modelClass::query()->where($column, $value)->first();

        return $model instanceof Model ? $model : null;
    }

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value)) {
            return implode('|', $value);
        }

        return (string) $value;
    }
}
