<?php

namespace Tests\Concerns;

use App\Models\Material;
use App\Models\MaterialType;

/**
 * Catálogo mínimo para probar cotizaciones: un material de cada tipo con precio automático
 * y tres materiales que NO se pueden cotizar (de otro tipo, inactivo y sin precio).
 */
trait ConCatalogoDePrueba
{
    protected Material $espejo;

    protected Material $vidrio;

    protected Material $policarbonato;

    protected Material $espejoInactivo;

    protected Material $espejoSinPrecio;

    protected function crearCatalogoDePrueba(): void
    {
        $tipoEspejo = MaterialType::factory()->create(['name' => 'Espejo']);
        $tipoVidrio = MaterialType::factory()->create(['name' => 'Vidrio']);
        $tipoPolicarbonato = MaterialType::factory()->create(['name' => 'Policarbonato']);

        $this->espejo = Material::factory()->for($tipoEspejo)->create([
            'name' => 'Espejo luna', 'thickness_mm' => 4, 'color' => null, 'price' => 450, 'price_unit' => 'm²', 'is_active' => true,
        ]);
        $this->vidrio = Material::factory()->for($tipoVidrio)->create([
            'name' => 'Vidrio claro', 'thickness_mm' => 6, 'color' => 'Transparente', 'price' => 300, 'price_unit' => 'm²', 'is_active' => true,
        ]);
        $this->policarbonato = Material::factory()->for($tipoPolicarbonato)->create([
            'name' => 'Policarbonato azul', 'thickness_mm' => 3, 'color' => 'Azul', 'price' => 400, 'price_unit' => 'm²', 'is_active' => true,
        ]);
        $this->espejoInactivo = Material::factory()->for($tipoEspejo)->create([
            'name' => 'Espejo antiguo', 'price' => 500, 'price_unit' => 'm²', 'is_active' => false,
        ]);
        $this->espejoSinPrecio = Material::factory()->for($tipoEspejo)->create([
            'name' => 'Espejo sin lista', 'price' => null, 'price_unit' => null, 'is_active' => true,
        ]);
    }

    /** Un espejo rectangular de 100 × 100 cm, sin marco ni instalación. */
    protected function lineaDeEspejo(array $cambios = []): array
    {
        return array_merge([
            'category' => 'espejos', 'shape' => 'rectangulo', 'width_cm' => 100, 'height_cm' => 100,
            'material_id' => $this->espejo->id, 'quantity' => 1,
        ], $cambios);
    }

    /** Un marco con doble cristal de 60 × 100 cm, línea económica en tono natural. */
    protected function lineaDeMarco(array $cambios = []): array
    {
        return array_merge([
            'category' => 'marcos', 'shape' => 'rectangulo', 'width_cm' => 60, 'height_cm' => 100,
            'material_id' => $this->vidrio->id, 'frame_line' => 'economico', 'frame_tone' => 'natural', 'quantity' => 1,
        ], $cambios);
    }

    /** Un círculo de policarbonato de 50 cm de diámetro. */
    protected function lineaDePolicarbonato(array $cambios = []): array
    {
        return array_merge([
            'category' => 'policarbonato', 'shape' => 'circulo', 'width_cm' => 50,
            'material_id' => $this->policarbonato->id, 'quantity' => 1,
        ], $cambios);
    }

    /** Un producto con asesor: sin material ni precio. */
    protected function lineaConAsesor(array $cambios = []): array
    {
        return array_merge([
            'category' => 'mosquiteros', 'quantity' => 1, 'notes' => 'Mosquitero para ventana corrediza, color negro.',
        ], $cambios);
    }
}
