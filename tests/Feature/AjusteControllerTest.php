<?php

namespace Tests\Feature;

use App\Models\Ajuste;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AjusteControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_adjustments(): void
    {
        $response = $this->get(route('admin.ajustes.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_view_adjustment_form(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.ajustes.index'));

        $response->assertOk()
            ->assertSee('Ajustes de la farmacia')
            ->assertSee('href="'.route('admin.ajustes.index').'"', false)
            ->assertSee('bi-gear-fill', false)
            ->assertSee('name="nombre"', false)
            ->assertSee('name="logo"', false)
            ->assertSee('<select', false)
            ->assertSee('value="MXN"', false)
            ->assertSee('Mexican Peso');
    }

    public function test_valid_adjustments_and_logo_are_saved(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.ajustes.store'), [
            'nombre' => 'Farmacia Central',
            'descripcion' => 'Atención todos los días',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'web' => 'https://farmacia.test',
            'logo' => UploadedFile::fake()->create('logo.png', 100, 'image/png'),
        ]);

        $response->assertRedirect(route('admin.ajustes.index'))
            ->assertSessionHas('success', 'Ajustes guardados correctamente.');

        $this->assertDatabaseHas('ajustes', [
            'nombre' => 'Farmacia Central',
            'descripcion' => 'Atención todos los días',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'MXN',
            'web' => 'https://farmacia.test',
        ]);

        $ajuste = Ajuste::query()->firstOrFail();

        $this->assertNotNull($ajuste->logo);
        Storage::disk('public')->assertExists($ajuste->logo);
        $this->assertDatabaseCount('ajustes', 1);
    }

    public function test_invalid_adjustments_are_not_saved(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.ajustes.store'), []);

        $response->assertSessionHasErrors([
            'nombre' => 'El campo nombre es obligatorio.',
            'direccion',
            'telefono',
            'email',
            'divisa',
        ]);
        $this->assertDatabaseCount('ajustes', 0);
    }

    public function test_divisa_must_be_listed_in_the_currency_file(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('admin.ajustes.store'), [
            'nombre' => 'Farmacia Central',
            'direccion' => 'Calle Principal 123',
            'telefono' => '5551234567',
            'email' => 'contacto@farmacia.test',
            'divisa' => 'INVALID',
        ]);

        $response->assertSessionHasErrors('divisa');
        $this->assertDatabaseCount('ajustes', 0);
    }
}
