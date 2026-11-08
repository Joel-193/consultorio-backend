<?php

namespace Database\Seeders;

use App\Models\ConsultationType;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Billable services. The consultation types come with their migration; one extra inactive
 * type shows how the administrator retires a type without deleting it.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['nombre' => 'Consulta ginecológica', 'precio' => 40],
            ['nombre' => 'Control prenatal', 'precio' => 40],
            ['nombre' => 'Ecografía obstétrica', 'precio' => 50],
            ['nombre' => 'Ecografía transvaginal', 'precio' => 50],
            ['nombre' => 'Papanicolaou', 'precio' => 25],
            ['nombre' => 'Colocación de DIU', 'precio' => 80],
        ] as $service) {
            Service::factory()->create($service);
        }

        ConsultationType::firstOrCreate(['nombre' => 'Ecografía (antiguo)'], ['duracion_minutos' => 30, 'activo' => false]);
    }
}
