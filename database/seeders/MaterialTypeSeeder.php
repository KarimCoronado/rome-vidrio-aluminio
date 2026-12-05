<?php

namespace Database\Seeders;

use App\Models\MaterialType;
use Illuminate\Database\Seeder;

class MaterialTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            'Vidrio' => 'Vidrios para ventanas, puertas, canceles y marcos.',
            'Espejo' => 'Espejos de luna, con o sin marco.',
            'Aluminio' => 'Perfiles de aluminio para ventanas, puertas y estructuras.',
            'Policarbonato' => 'Láminas de policarbonato para techos y cubiertas.',
            'Acrílico' => 'Láminas de acrílico para protecciones y rotulación.',
        ];

        foreach ($types as $name => $description) {
            MaterialType::firstOrCreate(
                ['name' => $name],
                ['description' => $description]
            );
        }
    }
}
