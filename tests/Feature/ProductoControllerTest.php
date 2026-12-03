<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\DenominacionComunInternacional;
use App\Models\FormaFarmaceutica;
use App\Models\Laboratorio;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Models\Sinonimia;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductoControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_products_index_shows_image_and_transfer_controls(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.productos.index'))
            ->assertOk()
            ->assertSee('Exportar CSV')
            ->assertSee('Importar CSV')
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="imagen"', false)
            ->assertSee('data-role="imagen-preview"', false);
    }

    public function test_product_can_be_created_with_image_and_inventory_details(): void
    {
        Storage::fake('public');

        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Tableta', 'estado' => 'activo']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Central', 'estado' => 'activo']);
        $presentacion = Presentacion::create(['nombre' => 'Caja x 20', 'estado' => 'activo']);
        $denominacion = DenominacionComunInternacional::create(['nombre' => 'Paracetamol', 'estado' => 'activo']);
        $sinonimia = Sinonimia::create(['nombre' => 'Panadol', 'denominacion_id' => $denominacion->id]);

        $this->actingAs(User::factory()->create());

        $this->post(route('admin.productos.store'), [
            'sinonimia_id' => $sinonimia->id,
            'codigo_producto' => 'MED-PAR-001',
            'codigo_barra' => '7801234567890',
            'categoria_id' => $categoria->id,
            'laboratorio_id' => $laboratorio->id,
            'forma_farmaceutica_id' => $forma->id,
            'presentacion' => $presentacion->nombre,
            'concentacion' => '500 mg',
            'accion_terapeutica' => 'Analgésico',
            'unidad_medida' => 'caja',
            'descripcion' => 'Indicado para dolor y fiebre.',
            'usa_receta' => 1,
            'precio' => 12.5,
            'stock' => 8,
            'imagen' => UploadedFile::fake()->image('producto.jpg', 200, 200),
        ])->assertRedirect(route('admin.productos.index'));

        $producto = Producto::query()->where('codigo_producto', 'MED-PAR-001')->firstOrFail();

        $this->assertSame('Paracetamol', $producto->nombre);
        $this->assertSame('Panadol', $producto->nombre_comercial);
        $this->assertSame('500 mg', $producto->concentacion);
        $this->assertSame('Analgésico', $producto->accion_terapeutica);
        $this->assertSame('caja', $producto->unidad_medida);
        $this->assertTrue($producto->usa_receta);
        $this->assertSame($laboratorio->id, $producto->laboratorio_id);
        $this->assertNotNull($producto->imagen);
        $this->assertNotNull($producto->imagen_data);
        $this->assertContains($producto->imagen_mime, ['image/webp', 'image/jpeg']);
        Storage::disk('public')->assertExists($producto->imagen);

        $imagen = $this->get(route('admin.productos.imagen', $producto));

        $imagen->assertOk();
        $imagen->assertHeader('content-type', $producto->imagen_mime);
        $this->assertNotEmpty($imagen->getContent());
    }

    public function test_product_image_is_served_from_database_when_the_file_no_longer_exists(): void
    {
        Storage::fake('public');

        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Tableta', 'estado' => 'activo']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Central', 'estado' => 'activo']);

        $binaria = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');

        $producto = Producto::create([
            'nombre' => 'Paracetamol',
            'nombre_comercial' => 'Panadol',
            'codigo_producto' => 'MED-PAR-002',
            'precio' => 10,
            'stock' => 5,
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'laboratorio_id' => $laboratorio->id,
            'imagen' => 'productos/ya-no-existe.png',
            'imagen_data' => base64_encode($binaria),
            'imagen_mime' => 'image/png',
        ]);

        $this->actingAs(User::factory()->create());

        $this->assertStringContainsString(
            route('admin.productos.imagen', $producto, false),
            $producto->imagen_url,
        );

        Storage::disk('public')->assertMissing('productos/ya-no-existe.png');

        $response = $this->get(route('admin.productos.imagen', $producto));

        $response->assertOk();
        $response->assertHeader('content-type', 'image/png');
        $this->assertSame($binaria, $response->getContent());

        $this->get(route('admin.productos.index'))
            ->assertOk()
            ->assertSee(route('admin.productos.imagen', $producto, false), false);
    }

    public function test_product_can_be_updated_and_image_replaced(): void
    {
        Storage::fake('public');

        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Tableta', 'estado' => 'activo']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Central', 'estado' => 'activo']);
        $denominacion = DenominacionComunInternacional::create(['nombre' => 'Paracetamol', 'estado' => 'activo']);
        $sinonimia = Sinonimia::create(['nombre' => 'Panadol', 'denominacion_id' => $denominacion->id]);

        $producto = Producto::create([
            'nombre' => 'Paracetamol',
            'nombre_comercial' => 'Panadol',
            'sinonimia_id' => $sinonimia->id,
            'codigo_producto' => 'MED-PAR-001',
            'precio' => 10,
            'stock' => 5,
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'laboratorio_id' => $laboratorio->id,
            'imagen' => 'productos/anterior.jpg',
            'usa_receta' => false,
        ]);

        $this->actingAs(User::factory()->create());

        $this->put(route('admin.productos.update', $producto), [
            'sinonimia_id' => $sinonimia->id,
            'codigo_producto' => 'MED-PAR-001',
            'categoria_id' => $categoria->id,
            'laboratorio_id' => $laboratorio->id,
            'forma_farmaceutica_id' => $forma->id,
            'concentacion' => '1 g',
            'usa_receta' => 1,
            'precio' => 15,
            'stock' => 20,
            'imagen' => UploadedFile::fake()->image('nuevo.jpg', 200, 200),
        ])->assertRedirect(route('admin.productos.index'));

        $producto->refresh();

        $this->assertSame('1 g', $producto->concentacion);
        $this->assertTrue($producto->usa_receta);
        $this->assertSame(20, $producto->stock);
        $this->assertNotSame('productos/anterior.jpg', $producto->imagen);
        Storage::disk('public')->assertMissing('productos/anterior.jpg');
        Storage::disk('public')->assertExists($producto->imagen);
    }

    public function test_product_can_be_deleted_with_its_image(): void
    {
        Storage::fake('public');

        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Tableta', 'estado' => 'activo']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Central', 'estado' => 'activo']);

        $producto = Producto::create([
            'nombre' => 'Medicamento',
            'codigo_producto' => 'MED-DEL-001',
            'precio' => 10,
            'stock' => 1,
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'laboratorio_id' => $laboratorio->id,
            'imagen' => 'productos/eliminar.jpg',
        ]);
        Storage::disk('public')->put('productos/eliminar.jpg', 'contenido');

        $this->actingAs(User::factory()->create());

        $this->delete(route('admin.productos.destroy', $producto))
            ->assertRedirect(route('admin.productos.index'));

        $this->assertDatabaseMissing('productos', ['id' => $producto->id]);
        Storage::disk('public')->assertMissing('productos/eliminar.jpg');
    }

    public function test_products_index_can_be_filtered_by_search_and_category(): void
    {
        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $otraCategoria = Categoria::create(['nombre' => 'Antibióticos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Tableta', 'estado' => 'activo']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Central', 'estado' => 'activo']);

        Producto::create([
            'nombre' => 'Paracetamol',
            'nombre_comercial' => 'Panadol',
            'codigo_producto' => 'MED-PAR-001',
            'precio' => 10,
            'stock' => 5,
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'laboratorio_id' => $laboratorio->id,
        ]);

        Producto::create([
            'nombre' => 'Amoxicilina',
            'nombre_comercial' => 'Amoxil',
            'codigo_producto' => 'MED-AMO-001',
            'precio' => 20,
            'stock' => 30,
            'categoria_id' => $otraCategoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'laboratorio_id' => $laboratorio->id,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.productos.index', ['buscar' => 'Panadol']))
            ->assertOk()
            ->assertSee('Panadol')
            ->assertDontSee('Amoxil');

        $this->get(route('admin.productos.index', ['categoria_id' => $otraCategoria->id]))
            ->assertOk()
            ->assertSee('Amoxil')
            ->assertDontSee('Panadol');
    }
}
