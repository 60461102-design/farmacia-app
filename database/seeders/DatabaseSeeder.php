<?php

namespace Database\Seeders;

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
    }
}
