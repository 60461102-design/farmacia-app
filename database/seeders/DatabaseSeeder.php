<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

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
        )->assignRole('Super Admin');

        $ahora = now();

        $categorias = [
            'Analgésicos y Antipiréticos',
            'Antiinflamatorios',
            'Antibióticos',
            'Antigripales y Resfriado',
            'Antialérgicos y Antihistamínicos',
            'Gastrointestinales y Antiácidos',
            'Vitaminas y Suplementos',
            'Dermatología y Cuidado de la Piel',
            'Oftalmología y Cuidado Ocular',
            'Cardiología y Presión Arterial',
            'Diabetes y Control Glucémico',
            'Pediatría y Cuidado Infantil',
            'Salud Sexual y Reproductiva',
            'Primeros Auxilios y Curación',
            'Higiene y Cuidado Personal',
        ];

        foreach ($categorias as $nombre) {
            Categoria::query()->firstOrCreate(
                ['nombre' => $nombre],
                ['created_at' => $ahora, 'updated_at' => $ahora],
            );
        }
    }
}
