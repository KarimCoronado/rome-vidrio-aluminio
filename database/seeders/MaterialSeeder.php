<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\MaterialType;
use Illuminate\Database\Seeder;

class MaterialSeeder extends Seeder
{
    public function run(): void
    {
        // Datos de ejemplo: [nombre, espesor en mm, color]
        $catalogo = [
            'Vidrio' => [
                ['Vidrio claro', 3, 'Transparente'],
                ['Vidrio claro', 6, 'Transparente'],
                ['Vidrio templado', 6, 'Transparente'],
                ['Vidrio filtrasol', 6, 'Bronce'],
            ],
            'Aluminio' => [
                ['Perfil de aluminio natural', null, 'Natural'],
                ['Perfil de aluminio blanco', null, 'Blanco'],
            ],
            'Policarbonato' => [
                ['Policarbonato alveolar', 6, 'Transparente'],
                ['Policarbonato compacto', 3, 'Transparente'],
            ],
            'Acrílico' => [
                ['Acrílico transparente', 3, 'Transparente'],
                ['Acrílico de color', 3, 'Negro'],
            ],
        ];

        foreach ($catalogo as $typeName => $materials) {
            $type = MaterialType::where('name', $typeName)->firstOrFail();

            foreach ($materials as [$name, $thickness, $color]) {
                Material::firstOrCreate(
                    [
                        'material_type_id' => $type->id,
                        'name' => $name,
                        'thickness_mm' => $thickness,
                    ],
                    ['color' => $color, 'is_active' => true]
                );
            }
        }
    }
}