<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AjusteSeeder::class,
        ]);

        User::query()->firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Mayy',
                'password' => Hash::make('12345678'),
            ],
        )->assignRole('Super Admin');

        User::query()->firstOrCreate(
            ['email' => 'docente@farmacia.test'],
            [
                'name' => 'Docente',
                'password' => Hash::make('Docente12345'),
            ],
        )->assignRole('Super Admin');        User::query()->firstOrCreate(
            ['email' => 'docente@farmacia.test'],
            [
                'name' => 'Docente',
                'password' => Hash::make('Docente12345'),
            ],
        )->assignRole('Super Admin');

        $ahora = now();

        DB::table('categorias')->insert([
            ['nombre' => 'Analgésicos y Antipiréticos', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Antiinflamatorios', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Antibióticos', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Antigripales y Resfriado', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Antialérgicos y Antihistamínicos', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Gastrointestinales y Antiácidos', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Vitaminas y Suplementos', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Dermatología y Cuidado de la Piel', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Oftalmología y Cuidado Ocular', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Cardiología y Presión Arterial', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Diabetes y Control Glucémico', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Pediatría y Cuidado Infantil', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Salud Sexual y Reproductiva', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Primeros Auxilios y Curación', 'created_at' => $ahora, 'updated_at' => $ahora],
            ['nombre' => 'Higiene y Cuidado Personal', 'created_at' => $ahora, 'updated_at' => $ahora],
        ]);
    }
}

    }
}
