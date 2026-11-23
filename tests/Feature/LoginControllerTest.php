<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeded_account_can_sign_in_with_its_email_and_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $response = $this->post(route('login'), [
            'email' => 'admin@admin.com',
            'password' => '12345678',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs(User::query()->where('email', 'admin@admin.com')->firstOrFail());
        $this->assertDatabaseHas('ajustes', [
            'nombre' => 'Farmacia Central',
            'email' => 'contacto@farmaciacentral.test',
            'divisa' => 'PEN',
        ]);
    }

    public function test_invalid_credentials_show_a_spanish_error(): void
    {
        $user = User::factory()->create([
            'email' => 'usuario@farmacia.test',
            'password' => 'correct-password',
        ]);

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'incorrect-password',
        ]);

        $response->assertRedirect()
            ->assertSessionHasErrors([
                'email' => 'El correo electrónico o la contraseña no son correctos.',
            ]);
    }
}
