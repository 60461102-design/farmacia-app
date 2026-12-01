<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\DenominacionComunInternacional;
use App\Models\FormaFarmaceutica;
use App\Models\Laboratorio;
use App\Models\Producto;
use App\Models\Sinonimia;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class CatalogTransferTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_catalog_can_be_exported_as_csv(): void
    {
        Categoria::create(['nombre' => 'Analgésicos', 'descripcion' => 'Dolor y fiebre']);

        $response = $this->actingAs(User::factory()->create())
            ->get(route('admin.transferencias.export', 'categorias'));

        $response->assertOk();
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();

        $this->assertStringContainsString('nombre;descripcion', $csv);
        $this->assertStringContainsString('Analgésicos;"Dolor y fiebre"', $csv);
    }

    public function test_catalog_can_be_imported_from_csv(): void
    {
        $this->actingAs(User::factory()->create());

        $archivo = UploadedFile::fake()->createWithContent(
            'categorias.csv',
            "nombre;descripcion\nCardiología;Productos para el corazón\nDermatología;Productos para la piel\n",
        );

        $this->post(route('admin.transferencias.import', 'categorias'), ['archivo' => $archivo])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('categorias', [
            'nombre' => 'Cardiología',
            'descripcion' => 'Productos para el corazón',
        ]);
        $this->assertDatabaseHas('categorias', [
            'nombre' => 'Dermatología',
            'descripcion' => 'Productos para la piel',
        ]);
    }

    public function test_import_updates_existing_records(): void
    {
        Categoria::create(['nombre' => 'Cardiología', 'descripcion' => 'Anterior']);

        $this->actingAs(User::factory()->create());

        $archivo = UploadedFile::fake()->createWithContent(
            'categorias.csv',
            "nombre;descripcion\nCardiología;Actualizada\n",
        );

        $this->post(route('admin.transferencias.import', 'categorias'), ['archivo' => $archivo])
            ->assertRedirect();

        $this->assertDatabaseHas('categorias', [
            'nombre' => 'Cardiología',
            'descripcion' => 'Actualizada',
        ]);
        $this->assertSame(1, Categoria::query()->where('nombre', 'Cardiología')->count());
    }

    public function test_import_reports_rows_with_missing_required_fields(): void
    {
        $this->actingAs(User::factory()->create());

        $archivo = UploadedFile::fake()->createWithContent(
            'categorias.csv',
            "nombre;descripcion\n;Sin nombre\n",
        );

        $this->post(route('admin.transferencias.import', 'categorias'), ['archivo' => $archivo])
            ->assertRedirect()
            ->assertSessionHas('import_errors');

        $this->assertSame(0, Categoria::query()->count());
    }

    public function test_unknown_module_returns_not_found(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.transferencias.export', 'modulo-invalido'))
            ->assertNotFound();
    }

    public function test_laboratories_can_be_imported_with_all_fields(): void
    {
        $this->actingAs(User::factory()->create());

        $archivo = UploadedFile::fake()->createWithContent(
            'laboratorios.csv',
            "nombre;persona_contacto;telefono;email;direccion;estado\nLaboratorio Sur;Ana Pérez;555123;ana@example.com;Calle 1;activo\n",
        );

        $this->post(route('admin.transferencias.import', 'laboratorios'), ['archivo' => $archivo])
            ->assertRedirect();

        $this->assertDatabaseHas('laboratorios', [
            'nombre' => 'Laboratorio Sur',
            'persona_contacto' => 'Ana Pérez',
            'telefono' => '555123',
            'email' => 'ana@example.com',
            'direccion' => 'Calle 1',
            'estado' => 'activo',
        ]);
    }

    public function test_products_can_be_imported_with_related_catalogs(): void
    {
        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Tableta', 'estado' => 'activo']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Sur', 'estado' => 'activo']);
        $denominacion = DenominacionComunInternacional::create(['nombre' => 'Paracetamol', 'estado' => 'activo']);
        Sinonimia::create(['nombre' => 'Panadol', 'denominacion_id' => $denominacion->id]);

        $this->actingAs(User::factory()->create());

        $csv = implode("\n", [
            'codigo_producto;codigo_barra;nombre;nombre_comercial;descripcion;categoria;laboratorio;forma_farmaceutica;sinonimia;presentacion;concentacion;accion_terapeutica;unidad_medida;usa_receta;precio;stock;imagen',
            'MED-PAR-100;780000000001;Paracetamol;Panadol;Dolor y fiebre;Analgésicos;Laboratorio Sur;Tableta;Panadol;Caja x 20;500 mg;Analgésico;caja;1;12.50;30;productos/panadol.jpg',
            '',
        ]);

        $archivo = UploadedFile::fake()->createWithContent('productos.csv', $csv);

        $this->post(route('admin.transferencias.import', 'productos'), ['archivo' => $archivo])
            ->assertRedirect()
            ->assertSessionHas('success');

        $producto = Producto::query()->where('codigo_producto', 'MED-PAR-100')->firstOrFail();

        $this->assertSame('Paracetamol', $producto->nombre);
        $this->assertSame('Panadol', $producto->nombre_comercial);
        $this->assertSame($categoria->id, $producto->categoria_id);
        $this->assertSame($laboratorio->id, $producto->laboratorio_id);
        $this->assertSame($forma->id, $producto->forma_farmaceutica_id);
        $this->assertSame('500 mg', $producto->concentacion);
        $this->assertTrue($producto->usa_receta);
        $this->assertSame('productos/panadol.jpg', $producto->imagen);
    }

    public function test_export_requires_authentication(): void
    {
        $this->get(route('admin.transferencias.export', 'categorias'))
            ->assertRedirect(route('login'));
    }

    public function test_laboratory_export_contains_every_field(): void
    {
        Laboratorio::create([
            'nombre' => 'Laboratorio Sur',
            'persona_contacto' => 'Ana Pérez',
            'telefono' => '555123',
            'email' => 'ana@example.com',
            'direccion' => 'Calle 1',
            'estado' => 'activo',
        ]);

        $csv = $this->actingAs(User::factory()->create())
            ->get(route('admin.transferencias.export', 'laboratorios'))
            ->streamedContent();

        $this->assertStringContainsString('nombre;persona_contacto;telefono;email;direccion;estado', $csv);
        $this->assertStringContainsString('"Laboratorio Sur";"Ana Pérez";555123;ana@example.com;"Calle 1";activo', $csv);
    }
}
