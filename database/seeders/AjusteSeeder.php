<?php

namespace Database\Seeders;

use App\Models\Ajuste;
use Illuminate\Database\Seeder;

class AjusteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Ajuste::query()->firstOrCreate([], [
            'nombre' => 'Farmacia Central',
            'descripcion' => 'Farmacia de confianza para el cuidado de tu salud.',
            'direccion' => 'Av. Principal 123, Centro',
            'telefono' => '5551234567',
            'email' => 'contacto@farmaciacentral.test',
            'divisa' => 'PEN',
            'logo' => null,
            'web' => 'https://farmaciacentral.test',
        ]);
    }
}
