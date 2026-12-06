<?php

namespace Tests\Feature;

use App\Models\Material;
use Tests\TestCase;

class MaterialEtiquetaTest extends TestCase
{
    public function test_la_etiqueta_junta_nombre_espesor_y_color(): void
    {
        $material = new Material(['name' => 'Vidrio claro', 'thickness_mm' => 6, 'color' => 'Transparente']);

        $this->assertSame('Vidrio claro 6 mm Transparente', $material->etiqueta());
    }

    public function test_la_etiqueta_no_repite_el_color_si_el_nombre_ya_lo_dice(): void
    {
        $material = new Material(['name' => 'Policarbonato azul', 'thickness_mm' => 3, 'color' => 'Azul']);

        $this->assertSame('Policarbonato azul 3 mm', $material->etiqueta());
    }

    public function test_la_etiqueta_omite_el_espesor_y_el_color_si_no_los_tiene(): void
    {
        $this->assertSame('Vidrio reflecta', (new Material(['name' => 'Vidrio reflecta']))->etiqueta());
    }

    public function test_la_etiqueta_conserva_los_decimales_del_espesor(): void
    {
        $this->assertSame('Acrílico 2.5 mm', (new Material(['name' => 'Acrílico', 'thickness_mm' => 2.5]))->etiqueta());
        $this->assertSame('Acrílico 10 mm', (new Material(['name' => 'Acrílico', 'thickness_mm' => 10]))->etiqueta());
    }
}
