<?php

namespace Database\Seeders;

use App\Models\Material;
use App\Models\MaterialType;
use Illuminate\Database\Seeder;

class MaterialSeeder extends Seeder
{
    /**
     * Precios por m² tomados del Excel de presupuestos del taller (Tabla_de_persupuestos_2.xlsx)
     * y de lo que el taller confirmó para el acrílico y el policarbonato. No incluyen IVA.
     * Un precio nulo significa que el taller todavía no lo ha entregado.
     */
    public function run(): void
    {
        // [nombre, espesor en mm, color, precio por m²]
        $catalogo = [
            'Vidrio' => [
                ['Vidrio claro', 3, 'Transparente', 300],
                ['Vidrio claro', 6, 'Transparente', 500],
                ['Vidrio templado', 6, 'Transparente', 1160],
                ['Vidrio filtrasol', 6, 'Bronce', 600],
                ['Vidrio esmerilado', 3, null, 320],
                ['Vidrio esmerilado', 6, null, 1000],
                ['Vidrio reflecta', null, null, 2000],
                ['Vidrio bronce', null, 'Bronce', 300],
            ],
            'Espejo' => [
                ['Espejo luna', 3, null, 450],
                ['Espejo luna', 4, null, 900],
            ],
            'Aluminio' => [
                ['Perfil de aluminio natural', null, 'Natural', null],
                ['Perfil de aluminio blanco', null, 'Blanco', null],
            ],
            // Todo el policarbonato mide unos 3 mm y cuesta lo mismo: solo cambia el color.
            // "Otro color" se pide al proveedor; el cliente escribe cuál en las notas de su cotización.
            'Policarbonato' => [
                ['Policarbonato transparente', 3, 'Transparente', 400],
                ['Policarbonato blanco', 3, 'Blanco', 400],
                ['Policarbonato negro', 3, 'Negro', 400],
                ['Policarbonato azul', 3, 'Azul', 400],
                ['Policarbonato rojo', 3, 'Rojo', 400],
                ['Policarbonato verde', 3, 'Verde', 400],
                ['Policarbonato amarillo', 3, 'Amarillo', 400],
                ['Policarbonato naranja', 3, 'Naranja', 400],
                ['Policarbonato gris', 3, 'Gris', 400],
                ['Policarbonato bronce', 3, 'Bronce', 400],
                ['Policarbonato otro color', 3, 'Otro color', 400],
            ],
            'Acrílico' => [
                ['Acrílico blanco', null, 'Blanco', 1000],
                ['Acrílico transparente', null, 'Transparente', 1000],
                ['Acrílico perla', null, 'Perla', 1000],
            ],
        ];

        foreach ($catalogo as $typeName => $materials) {
            $type = MaterialType::where('name', $typeName)->firstOrFail();

            foreach ($materials as [$name, $thickness, $color, $price]) {
                // withTrashed: un material que el admin eliminó no se vuelve a crear al sembrar.
                $material = Material::withTrashed()->firstOrCreate(
                    [
                        'material_type_id' => $type->id,
                        'name' => $name,
                        'thickness_mm' => $thickness,
                    ],
                    ['color' => $color, 'is_active' => true]
                );

                // El precio solo se completa si el material no tiene uno: volver a sembrar
                // nunca pisa un precio que el admin haya cambiado desde el panel.
                if ($price !== null && $material->price === null) {
                    $material->update(['price' => $price, 'price_unit' => 'm²']);
                }
            }
        }
    }
}
