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
use Tests\TestCase;

class CatalogNavigationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_catalog_pages(): void
    {
        foreach ([
            'admin.laboratorios.index',
            'admin.formas.index',
            'admin.presentaciones.index',
            'admin.denominaciones.index',
        ] as $routeName) {
            $this->get(route($routeName))->assertRedirect(route('login'));
        }
    }

    public function test_authenticated_user_can_open_catalog_pages_with_sidebar(): void
    {
        $this->actingAs(User::factory()->create());

        foreach ([
            'admin.laboratorios.index' => 'Laboratorios',
            'admin.formas.index' => 'Formas farmacéuticas',
            'admin.presentaciones.index' => 'Presentaciones',
            'admin.denominaciones.index' => 'Denominaciones (DCI)',
        ] as $routeName => $title) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee($title)
                ->assertSee('sidebar-wrapper');
        }
    }

    public function test_authenticated_user_can_register_catalog_records(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('admin.laboratorios.store'), [
            'nombre' => 'Laboratorios Central',
            'persona_contacto' => 'Ana Pérez',
            'telefono' => '555123',
            'email' => 'contacto@example.com',
            'direccion' => 'Calle 1',
            'estado' => 'activo',
        ])->assertRedirect(route('admin.laboratorios.index'));

        $this->post(route('admin.formas.store'), [
            'codigo' => 'TAB',
            'nombre' => 'Tableta',
            'descripcion' => 'Forma sólida',
            'estado' => 'activo',
        ])->assertRedirect(route('admin.formas.index'));

        $this->post(route('admin.presentaciones.store'), [
            'nombre' => 'Blíster',
            'descripcion' => 'Empaque individual',
            'estado' => 'activo',
        ])->assertRedirect(route('admin.presentaciones.index'));

        $this->post(route('admin.denominaciones.store'), [
            'nombre' => 'Ácido acetilsalicílico',
            'descripcion' => 'Principio activo',
            'estado' => 'activo',
        ])->assertRedirect(route('admin.denominaciones.index'));

        $this->assertDatabaseHas('laboratorios', ['nombre' => 'Laboratorios Central', 'persona_contacto' => 'Ana Pérez']);
        $this->assertDatabaseHas('formas_farmaceuticas', ['codigo' => 'TAB', 'nombre' => 'Tableta']);
        $this->assertDatabaseHas('presentaciones', ['nombre' => 'Blíster', 'estado' => 'activo']);
        $this->assertDatabaseHas('denominaciones_comunes_internacionales', ['nombre' => 'Ácido acetilsalicílico']);
    }

    public function test_dci_search_includes_synonymias_associated_with_products(): void
    {
        $this->actingAs(User::factory()->create());
        $denominacion = DenominacionComunInternacional::create([
            'nombre' => 'Ácido acetilsalicílico',
            'estado' => 'activo',
        ]);
        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Tableta', 'estado' => 'activo']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Central', 'estado' => 'activo']);

        $this->post(route('admin.sinonimias.store'), [
            'nombre' => 'Aspirina',
            'denominacion_id' => $denominacion->id,
        ])->assertRedirect(route('admin.sinonimias.index'));
        $this->post(route('admin.sinonimias.store'), [
            'nombre' => 'ASA',
            'denominacion_id' => $denominacion->id,
        ])->assertRedirect(route('admin.sinonimias.index'));
        $sinonimia = Sinonimia::where('nombre', 'Aspirina')->firstOrFail();
        $producto = Producto::create([
            'nombre' => $denominacion->nombre,
            'nombre_comercial' => $sinonimia->nombre,
            'sinonimia_id' => $sinonimia->id,
            'precio' => 10,
            'stock' => 5,
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'laboratorio_id' => $laboratorio->id,
        ]);
        Sinonimia::where('nombre', 'ASA')->update(['producto_id' => $producto->id]);

        $response = $this->get(route('admin.denominaciones.index', ['buscar' => 'Aspirina']))
            ->assertOk()
            ->assertSee('Ácido acetilsalicílico');
        $this->assertSame(1, (int) $response->viewData('productosPorDenominacion')[$denominacion->id]);

        $this->assertDatabaseHas('sinonimias', [
            'nombre' => 'Aspirina',
            'denominacion_id' => $denominacion->id,
            'producto_id' => null,
        ]);
        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'sinonimia_id' => $sinonimia->id,
        ]);
        $this->assertDatabaseHas('sinonimias', [
            'nombre' => 'ASA',
            'producto_id' => $producto->id,
        ]);
    }

    public function test_synonymias_can_be_registered_without_an_existing_product(): void
    {
        $this->actingAs(User::factory()->create());
        $denominacion = DenominacionComunInternacional::create([
            'nombre' => 'Paracetamol',
            'estado' => 'activo',
        ]);

        $this->post(route('admin.sinonimias.store'), [
            'nombre' => 'Acetaminofén',
            'denominacion_id' => $denominacion->id,
        ])->assertRedirect(route('admin.sinonimias.index'))
            ->assertSessionHas('success', 'Sinonimia creada correctamente.');

        $this->assertDatabaseHas('sinonimias', [
            'nombre' => 'Acetaminofén',
            'denominacion_id' => $denominacion->id,
            'producto_id' => null,
        ]);
    }

    public function test_renaming_a_presentation_updates_existing_products(): void
    {
        $this->actingAs(User::factory()->create());
        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Tableta', 'estado' => 'activo']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Central', 'estado' => 'activo']);
        $presentacion = Presentacion::create([
            'nombre' => 'Caja x 20 tabletas',
            'estado' => 'activo',
        ]);
        $producto = Producto::create([
            'nombre' => 'Medicamento',
            'precio' => 10,
            'stock' => 5,
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'laboratorio_id' => $laboratorio->id,
            'presentacion' => $presentacion->nombre,
        ]);

        $this->put(route('admin.presentaciones.update', $presentacion), [
            'nombre' => 'Caja x 30 tabletas',
            'descripcion' => 'Nuevo empaque',
            'estado' => 'activo',
        ])->assertRedirect(route('admin.presentaciones.index'));

        $this->assertDatabaseHas('presentaciones', [
            'id' => $presentacion->id,
            'nombre' => 'Caja x 30 tabletas',
        ]);
        $this->assertDatabaseHas('productos', [
            'id' => $producto->id,
            'presentacion' => 'Caja x 30 tabletas',
        ]);
    }

    public function test_user_can_update_and_delete_unused_catalog_records(): void
    {
        $this->actingAs(User::factory()->create());
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio anterior', 'estado' => 'activo']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Forma anterior', 'estado' => 'activo']);
        $presentacion = Presentacion::create(['nombre' => 'Caja anterior', 'estado' => 'activo']);
        $denominacion = DenominacionComunInternacional::create(['nombre' => 'DCI anterior', 'estado' => 'activo']);

        $this->put(route('admin.laboratorios.update', $laboratorio), [
            'nombre' => 'Laboratorio actualizado',
            'estado' => 'inactivo',
        ])->assertRedirect(route('admin.laboratorios.index'));
        $this->put(route('admin.formas.update', $forma), [
            'nombre' => 'Forma actualizada',
            'estado' => 'inactivo',
        ])->assertRedirect(route('admin.formas.index'));
        $this->put(route('admin.presentaciones.update', $presentacion), [
            'nombre' => 'Caja actualizada',
            'estado' => 'inactivo',
        ])->assertRedirect(route('admin.presentaciones.index'));
        $this->put(route('admin.denominaciones.update', $denominacion), [
            'nombre' => 'DCI actualizada',
            'estado' => 'inactivo',
        ])->assertRedirect(route('admin.denominaciones.index'));

        $this->assertDatabaseHas('laboratorios', ['id' => $laboratorio->id, 'nombre' => 'Laboratorio actualizado']);
        $this->assertDatabaseHas('formas_farmaceuticas', ['id' => $forma->id, 'nombre' => 'Forma actualizada']);
        $this->assertDatabaseHas('presentaciones', ['id' => $presentacion->id, 'nombre' => 'Caja actualizada']);
        $this->assertDatabaseHas('denominaciones_comunes_internacionales', ['id' => $denominacion->id, 'nombre' => 'DCI actualizada']);

        $this->delete(route('admin.laboratorios.destroy', $laboratorio))->assertRedirect(route('admin.laboratorios.index'));
        $this->delete(route('admin.formas.destroy', $forma))->assertRedirect(route('admin.formas.index'));
        $this->delete(route('admin.presentaciones.destroy', $presentacion))->assertRedirect(route('admin.presentaciones.index'));
        $this->delete(route('admin.denominaciones.destroy', $denominacion))->assertRedirect(route('admin.denominaciones.index'));

        $this->assertDatabaseMissing('laboratorios', ['id' => $laboratorio->id]);
        $this->assertDatabaseMissing('formas_farmaceuticas', ['id' => $forma->id]);
        $this->assertDatabaseMissing('presentaciones', ['id' => $presentacion->id]);
        $this->assertDatabaseMissing('denominaciones_comunes_internacionales', ['id' => $denominacion->id]);
    }

    public function test_product_can_be_registered_with_a_catalog_presentation(): void
    {
        $this->actingAs(User::factory()->create());
        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Tableta', 'estado' => 'activo']);
        Laboratorio::create(['nombre' => 'Laboratorio Central', 'estado' => 'activo']);
        $denominacion = DenominacionComunInternacional::create([
            'nombre' => 'Ácido acetilsalicílico',
            'estado' => 'activo',
        ]);
        $sinonimia = Sinonimia::create([
            'nombre' => 'Aspirina',
            'denominacion_id' => $denominacion->id,
        ]);
        $presentacion = Presentacion::create([
            'nombre' => 'Blíster x 10',
            'estado' => 'activo',
        ]);

        $this->post(route('admin.productos.store'), [
            'sinonimia_id' => $sinonimia->id,
            'codigo_producto' => 'MED-ASP-001',
            'codigo_barra' => '7801234567890',
            'precio' => 10,
            'stock' => 5,
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'presentacion' => $presentacion->nombre,
            'nombre' => 'Este valor enviado por el navegador debe ignorarse',
        ])->assertRedirect(route('admin.productos.index'));

        $this->assertDatabaseHas('productos', [
            'nombre' => 'Ácido acetilsalicílico',
            'nombre_comercial' => 'Aspirina',
            'sinonimia_id' => $sinonimia->id,
            'codigo_producto' => 'MED-ASP-001',
            'codigo_barra' => '7801234567890',
            'presentacion' => 'Blíster x 10',
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
        ]);
    }

    public function test_product_form_offers_synonymias_with_their_generic_names(): void
    {
        $user = User::factory()->create();
        $denominacion = DenominacionComunInternacional::create([
            'nombre' => 'Ácido acetilsalicílico',
            'estado' => 'activo',
        ]);
        $sinonimia = Sinonimia::create([
            'nombre' => 'Aspirina',
            'denominacion_id' => $denominacion->id,
        ]);
        FormaFarmaceutica::create([
            'nombre' => 'Tableta',
            'descripcion' => 'Forma sólida de administración oral.',
            'estado' => 'activo',
        ]);

        $this->actingAs($user)
            ->get(route('admin.productos.index'))
            ->assertOk()
            ->assertSee('Código del producto')
            ->assertSee('Código de barras')
            ->assertSee('Nombre Comercial')
            ->assertSee('Nombre Genérico')
            ->assertSee('Forma farmacéutica')
            ->assertSee('data-generic-name="Ácido acetilsalicílico"', false)
            ->assertSee('data-description="Forma sólida de administración oral."', false)
            ->assertSee('value="'.$sinonimia->id.'"', false);
    }

    public function test_product_cannot_use_a_synonymia_with_an_inactive_dci(): void
    {
        $this->actingAs(User::factory()->create());
        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $denominacion = DenominacionComunInternacional::create([
            'nombre' => 'Ácido acetilsalicílico',
            'estado' => 'inactivo',
        ]);
        $forma = FormaFarmaceutica::create([
            'nombre' => 'Tableta',
            'estado' => 'activo',
        ]);
        $sinonimia = Sinonimia::create([
            'nombre' => 'Aspirina',
            'denominacion_id' => $denominacion->id,
        ]);

        $this->post(route('admin.productos.store'), [
            'sinonimia_id' => $sinonimia->id,
            'codigo_producto' => 'MED-ASP-002',
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'precio' => 10,
            'stock' => 5,
        ])->assertSessionHasErrors('sinonimia_id');

        $this->assertDatabaseMissing('productos', [
            'sinonimia_id' => $sinonimia->id,
        ]);
    }

    public function test_product_cannot_use_an_inactive_pharmaceutical_form(): void
    {
        $this->actingAs(User::factory()->create());
        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create([
            'nombre' => 'Forma inactiva',
            'estado' => 'inactivo',
        ]);
        $denominacion = DenominacionComunInternacional::create([
            'nombre' => 'Ácido acetilsalicílico',
            'estado' => 'activo',
        ]);
        $sinonimia = Sinonimia::create([
            'nombre' => 'Aspirina',
            'denominacion_id' => $denominacion->id,
        ]);

        $this->post(route('admin.productos.store'), [
            'sinonimia_id' => $sinonimia->id,
            'codigo_producto' => 'MED-ASP-003',
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'precio' => 10,
            'stock' => 5,
        ])->assertSessionHasErrors('forma_farmaceutica_id');

        $this->assertDatabaseMissing('productos', [
            'codigo_producto' => 'MED-ASP-003',
        ]);
    }

    public function test_form_with_associated_products_shows_warning_and_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $categoria = Categoria::create(['nombre' => 'Analgésicos']);
        $forma = FormaFarmaceutica::create(['nombre' => 'Aerosol inhalatorio', 'codigo' => 'AER INH', 'estado' => 'activo']);
        $laboratorio = Laboratorio::create(['nombre' => 'Laboratorio Central', 'estado' => 'activo']);
        Producto::create([
            'nombre' => 'Medicamento',
            'precio' => 10,
            'stock' => 5,
            'categoria_id' => $categoria->id,
            'forma_farmaceutica_id' => $forma->id,
            'laboratorio_id' => $laboratorio->id,
        ]);

        $this->actingAs($user)
            ->get(route('admin.formas.index'))
            ->assertOk()
            ->assertSee('Las formas con productos asociados no se pueden eliminar.')
            ->assertSee('disabled', false);

        $this->delete(route('admin.formas.destroy', $forma))
            ->assertRedirect(route('admin.formas.index'))
            ->assertSessionHas('error', 'No se puede eliminar una forma farmacéutica asociada a productos.');

        $this->assertDatabaseHas('formas_farmaceuticas', [
            'id' => $forma->id,
            'nombre' => 'Aerosol inhalatorio',
        ]);
    }
}
