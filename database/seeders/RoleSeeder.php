<?php

namespace Database\Seeders;

use Database\Factories\RoleFactory;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        
        Role:: create(['name' => 'Super Admin','guard_name' => 'web',]);
        Role:: create(['name' => 'Administrador','guard_name' => 'web',]);
        Role:: create(['name' => 'Contador','guard_name' => 'web',]);
        Role:: create(['name' => 'Vendedor','guard_name' => 'web',]);
        Role:: create(['name' => 'Empleado','guard_name' => 'web',]);
    }
}
