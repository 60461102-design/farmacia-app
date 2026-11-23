<?php

namespace Tests\Feature;

use App\Models\Empleado;
use App\Models\Sucursal;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EmpleadoControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login_from_employees(): void
    {
        $response = $this->get(route('admin.empleados.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_authenticated_user_sees_employee_list_and_crud_modals(): void
    {
        $authenticatedUser = User::factory()->create();
        $employeeUser = User::factory()->create(['email' => 'empleado@example.com']);
        $sucursal = Sucursal::factory()->create(['nombre' => 'Sucursal Central']);
        $empleado = Empleado::factory()->create([
            'usuario_id' => $employeeUser->id,
            'sucursal_id' => $sucursal->id,
            'nombres' => 'María',
            'apellidos' => 'Pérez',
            'numero_doc' => 'DOC-1001',
            'avatar' => 'empleados/avatar-actual.png',
        ]);

        $response = $this->actingAs($authenticatedUser)->get(route('admin.empleados.index'));

        $response->assertOk()
            ->assertSee('Listado de empleados registrados')
            ->assertSee('María')
            ->assertSee('Pérez')
            ->assertSee($employeeUser->email)
            ->assertSee('Sucursal Central')
            ->assertSee('editEmpleadoModal-'.$empleado->id)
            ->assertSee('deleteEmpleadoModal-'.$empleado->id)
            ->assertSee('empleado-modal-dialog', false)
            ->assertSee('empleado-modal-body', false)
            ->assertSee('max-height: calc(100vh - 2rem)', false)
            ->assertDontSee('name="usuario_id"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="sucursal_id"', false)
            ->assertSee('name="avatar"', false)
            ->assertSee('data-avatar-input', false)
            ->assertSee('create-empleado-avatar-preview')
            ->assertSee('edit-empleado-'.$empleado->id.'-avatar-preview')
            ->assertSee('empleados/avatar-actual.png')
            ->assertSee('Vista previa del avatar')
            ->assertSee('URL.createObjectURL', false)
            ->assertSee('URL.revokeObjectURL', false)
            ->assertSee('input-group-text', false);
    }

    public function test_employee_is_created_with_valid_data_and_avatar(): void
    {
        Storage::fake('public');
        $authenticatedUser = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $this->createEmployeeRole();
        $payload = $this->validEmployeePayload($sucursal);
        $payload['avatar'] = UploadedFile::fake()->image('empleado.png');

        $response = $this->actingAs($authenticatedUser)->post(route('admin.empleados.store'), $payload);

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('success', 'Empleado creado correctamente.');
        $empleado = Empleado::query()->where('numero_doc', 'DOC-2001')->firstOrFail();
        $this->assertDatabaseHas('empleados', [
            'usuario_id' => $empleado->usuario_id,
            'sucursal_id' => $sucursal->id,
            'nombres' => 'María',
            'apellidos' => 'Pérez',
            'tipo_doc' => 'DNI',
            'numero_doc' => 'DOC-2001',
            'telefono' => '555-123-4567',
            'direccion' => 'Avenida Central 123',
            'profesion' => 'Farmacéutica',
            'fecha_nacimiento' => '1990-05-12',
            'genero' => 'F',
            'estado' => 'activo',
        ]);

        $this->assertNotNull($empleado->avatar);
        Storage::disk('public')->assertExists($empleado->avatar);
        $this->assertSame('María Pérez', $empleado->usuario->name);
        $this->assertSame('empleado@example.com', $empleado->usuario->email);
        $this->assertTrue(Hash::check('DOC-2001', $empleado->usuario->password));
        $this->assertTrue($empleado->usuario->hasRole('Empleado'));
    }

    public function test_employee_required_fields_are_validated(): void
    {
        $authenticatedUser = User::factory()->create();

        $response = $this->actingAs($authenticatedUser)->post(route('admin.empleados.store'), [
            '_empleado_form' => 'create',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'El campo correo electrónico es obligatorio.',
            'sucursal_id' => 'El campo sucursal es obligatorio.',
            'nombres' => 'El campo nombres es obligatorio.',
            'apellidos',
            'tipo_doc',
            'numero_doc',
            'telefono',
            'direccion',
            'profesion',
            'fecha_nacimiento',
            'genero',
            'estado',
        ]);
        $this->assertDatabaseCount('empleados', 0);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_employee_rejects_invalid_enums_and_missing_relations(): void
    {
        $authenticatedUser = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        $payload = $this->validEmployeePayload($sucursal);
        $payload['email'] = 'correo-invalido';
        $payload['sucursal_id'] = 999999;
        $payload['tipo_doc'] = 'INVALIDO';
        $payload['genero'] = 'X';
        $payload['estado'] = 'borrado';

        $response = $this->actingAs($authenticatedUser)->post(route('admin.empleados.store'), $payload);

        $response->assertSessionHasErrors(['email', 'sucursal_id', 'tipo_doc', 'genero', 'estado']);
        $this->assertDatabaseCount('empleados', 0);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_employee_email_must_be_unique_among_user_accounts(): void
    {
        $authenticatedUser = User::factory()->create();
        $existingUser = User::factory()->create(['email' => 'ocupado@example.com']);
        $sucursal = Sucursal::factory()->create();
        $payload = $this->validEmployeePayload($sucursal, 'ocupado@example.com');

        $response = $this->actingAs($authenticatedUser)->post(route('admin.empleados.store'), $payload);

        $response->assertSessionHasErrors('email');
        $this->assertDatabaseCount('empleados', 0);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_employee_document_number_must_be_unique(): void
    {
        $authenticatedUser = User::factory()->create();
        $employeeUser = User::factory()->create();
        $sucursal = Sucursal::factory()->create();
        Empleado::factory()->create([
            'usuario_id' => $employeeUser->id,
            'sucursal_id' => $sucursal->id,
            'numero_doc' => 'DOC-3001',
        ]);
        $payload = $this->validEmployeePayload($sucursal);
        $payload['numero_doc'] = 'DOC-3001';

        $response = $this->actingAs($authenticatedUser)->post(route('admin.empleados.store'), $payload);

        $response->assertSessionHasErrors('numero_doc');
        $this->assertDatabaseCount('empleados', 1);
    }

    public function test_employee_can_be_updated_and_marked_inactive(): void
    {
        Storage::fake('public');
        $authenticatedUser = User::factory()->create();
        $employeeUser = User::factory()->create(['email' => 'anterior@example.com']);
        $this->createEmployeeRole();
        $sucursal = Sucursal::factory()->create();
        $avatar = UploadedFile::fake()->image('empleado.png')->store('empleados', 'public');
        $empleado = Empleado::factory()->create([
            'usuario_id' => $employeeUser->id,
            'sucursal_id' => $sucursal->id,
            'numero_doc' => 'DOC-4001',
            'avatar' => $avatar,
        ]);
        $payload = $this->validEmployeePayload($sucursal, 'actualizado@example.com');
        $payload['nombres'] = 'Nombre actualizado';
        $payload['numero_doc'] = 'DOC-4001';
        $payload['estado'] = 'inactivo';

        $response = $this->actingAs($authenticatedUser)->put(route('admin.empleados.update', $empleado), $payload);

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('success', 'Empleado actualizado correctamente.');
        $this->assertDatabaseHas('empleados', [
            'id' => $empleado->id,
            'nombres' => 'Nombre actualizado',
            'numero_doc' => 'DOC-4001',
            'estado' => 'inactivo',
            'avatar' => $avatar,
        ]);
        Storage::disk('public')->assertExists($avatar);
        $this->assertSame('Nombre actualizado Pérez', $empleado->fresh()->usuario->name);
        $this->assertSame('actualizado@example.com', $empleado->fresh()->usuario->email);
        $this->assertTrue($empleado->fresh()->usuario->hasRole('Empleado'));
        $this->assertTrue(Hash::check('password', $empleado->fresh()->usuario->password));
    }

    public function test_changing_employee_document_updates_the_initial_account_password(): void
    {
        $authenticatedUser = User::factory()->create();
        $employeeUser = User::factory()->create();
        $this->createEmployeeRole();
        $sucursal = Sucursal::factory()->create();
        $empleado = Empleado::factory()->create([
            'usuario_id' => $employeeUser->id,
            'sucursal_id' => $sucursal->id,
            'numero_doc' => 'DOC-OLD',
        ]);
        $payload = $this->validEmployeePayload($sucursal, $employeeUser->email);
        $payload['numero_doc'] = 'DOC-NEW';

        $response = $this->actingAs($authenticatedUser)->put(route('admin.empleados.update', $empleado), $payload);

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('success', 'Empleado actualizado correctamente.');
        $this->assertDatabaseHas('empleados', ['id' => $empleado->id, 'numero_doc' => 'DOC-NEW']);
        $this->assertTrue(Hash::check('DOC-NEW', $employeeUser->fresh()->password));
    }

    public function test_employee_can_be_deleted_with_its_avatar(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $avatar = UploadedFile::fake()->image('empleado.png')->store('empleados', 'public');
        $empleado = Empleado::factory()->create([
            'usuario_id' => $user->id,
            'avatar' => $avatar,
        ]);

        $response = $this->actingAs($user)->delete(route('admin.empleados.destroy', $empleado));

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('success', 'Empleado eliminado correctamente.');
        $this->assertDatabaseMissing('empleados', ['id' => $empleado->id]);
        Storage::disk('public')->assertMissing($avatar);
    }

    public function test_employee_avatar_is_replaced_and_previous_file_is_deleted(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->createEmployeeRole();
        $sucursal = Sucursal::factory()->create();
        $previousAvatar = UploadedFile::fake()->image('anterior.png')->store('empleados', 'public');
        $empleado = Empleado::factory()->create([
            'usuario_id' => $user->id,
            'sucursal_id' => $sucursal->id,
            'avatar' => $previousAvatar,
        ]);
        $payload = $this->validEmployeePayload($sucursal, $user->email);
        $payload['numero_doc'] = $empleado->numero_doc;
        $payload['avatar'] = UploadedFile::fake()->image('nuevo.png');

        $response = $this->actingAs($user)->put(route('admin.empleados.update', $empleado), $payload);

        $response->assertRedirect(route('admin.empleados.index'))
            ->assertSessionHas('success', 'Empleado actualizado correctamente.');
        $this->assertNotSame($previousAvatar, $empleado->fresh()->avatar);
        Storage::disk('public')->assertExists($empleado->fresh()->avatar);
        Storage::disk('public')->assertMissing($previousAvatar);
    }

    public function test_search_filters_employees_and_preserves_pagination(): void
    {
        $user = User::factory()->create();
        $sucursal = Sucursal::factory()->create();

        foreach (range(1, 12) as $number) {
            Empleado::factory()->create([
                'usuario_id' => $user->id,
                'sucursal_id' => $sucursal->id,
                'nombres' => 'Farmacia',
                'apellidos' => sprintf('Empleado %02d', $number),
                'numero_doc' => sprintf('DOC-%04d', $number),
            ]);
        }
        Empleado::factory()->create([
            'usuario_id' => $user->id,
            'sucursal_id' => $sucursal->id,
            'nombres' => 'Vendedor',
            'apellidos' => 'Externo',
            'numero_doc' => 'DOC-9999',
        ]);

        $firstPage = $this->actingAs($user)->get(route('admin.empleados.index', ['search' => 'Farmacia']));

        $firstPage->assertOk()
            ->assertSee('<strong>12</strong>', false)
            ->assertSee('Farmacia Empleado 01')
            ->assertDontSee('Farmacia Empleado 11')
            ->assertDontSee('Vendedor Externo')
            ->assertSee('search=Farmacia&amp;page=2', false);

        $secondPage = $this->get(route('admin.empleados.index', ['search' => 'Farmacia', 'page' => 2]));

        $secondPage->assertOk()
            ->assertSee('Mostrando 11 a 12 de 12 empleados')
            ->assertSee('Farmacia Empleado 11')
            ->assertSee('Farmacia Empleado 12')
            ->assertDontSee('Vendedor Externo');
    }

    public function test_search_matches_related_user_and_branch(): void
    {
        $user = User::factory()->create([
            'name' => 'Usuario Farmacia Especial',
            'email' => 'especial@example.com',
        ]);
        $sucursal = Sucursal::factory()->create(['nombre' => 'Sucursal Botánica']);
        $empleado = Empleado::factory()->create([
            'usuario_id' => $user->id,
            'sucursal_id' => $sucursal->id,
            'nombres' => 'Carlos',
            'numero_doc' => 'DOC-5001',
        ]);

        $userSearch = $this->actingAs($user)->get(route('admin.empleados.index', ['search' => 'especial@example.com']));
        $branchSearch = $this->get(route('admin.empleados.index', ['search' => 'Botánica']));

        $userSearch->assertOk()->assertSee($empleado->nombres);
        $branchSearch->assertOk()->assertSee($empleado->nombres)->assertSee('Sucursal Botánica');
    }

    public function test_employee_and_related_free_text_is_escaped_in_the_list_and_edit_modal(): void
    {
        $user = User::factory()->create([
            'name' => 'Usuario <script>alert("user")</script>',
            'email' => 'unsafe@example.com',
        ]);
        $sucursal = Sucursal::factory()->create([
            'nombre' => 'Sucursal <script>alert("branch")</script>',
        ]);
        $empleado = Empleado::factory()->create([
            'usuario_id' => $user->id,
            'sucursal_id' => $sucursal->id,
            'nombres' => 'Farmacia <script>alert("x")</script>',
            'direccion' => 'Calle <script>alert("address")</script>',
            'profesion' => '<script>alert("job")</script>',
            'numero_doc' => 'DOC-XSS',
        ]);

        $response = $this->actingAs($user)->get(route('admin.empleados.index'));

        $response->assertOk()
            ->assertSee('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&quot;address&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&quot;job&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&quot;user&quot;)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(&quot;branch&quot;)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert', false);
    }

    /**
     * @return array<string, mixed>
     */
    private function validEmployeePayload(Sucursal $sucursal, string $email = 'empleado@example.com'): array
    {
        return [
            'email' => $email,
            'sucursal_id' => $sucursal->id,
            'nombres' => 'María',
            'apellidos' => 'Pérez',
            'tipo_doc' => 'DNI',
            'numero_doc' => 'DOC-2001',
            'telefono' => '555-123-4567',
            'direccion' => 'Avenida Central 123',
            'profesion' => 'Farmacéutica',
            'fecha_nacimiento' => '1990-05-12',
            'genero' => 'F',
            'estado' => 'activo',
        ];
    }

    private function createEmployeeRole(): Role
    {
        return Role::create(['name' => 'Empleado', 'guard_name' => 'web']);
    }
}
