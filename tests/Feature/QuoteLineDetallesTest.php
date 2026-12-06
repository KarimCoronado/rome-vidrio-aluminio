<?php

namespace Tests\Feature;

use App\Models\QuoteLine;
use Tests\TestCase;

/** Cómo se describe una línea de cotización con palabras (correos y listados). No usa la base de datos. */
class QuoteLineDetallesTest extends TestCase
{
    public function test_el_producto_usa_el_nombre_del_catalogo_o_la_clave_si_no_existe(): void
    {
        $this->assertSame(config('catalogo.categorias.espejos.nombre'), (new QuoteLine(['category' => 'espejos']))->producto());
        $this->assertSame(config('catalogo.categorias.puertas-de-bano.nombre'), (new QuoteLine(['category' => 'puertas-de-bano']))->producto());
        $this->assertSame('categoria-vieja', (new QuoteLine(['category' => 'categoria-vieja']))->producto());
    }

    public function test_las_medidas_dependen_de_la_forma(): void
    {
        $this->assertSame('100 × 50 cm', (new QuoteLine(['shape' => 'rectangulo', 'width_cm' => 100, 'height_cm' => 50]))->medidas());
        $this->assertSame('60 × 60 cm', (new QuoteLine(['shape' => 'cuadrado', 'width_cm' => 60]))->medidas());
        $this->assertSame('diámetro 80 cm', (new QuoteLine(['shape' => 'circulo', 'width_cm' => 80]))->medidas());
        $this->assertSame('120 × 80 cm', (new QuoteLine(['shape' => 'media_luna', 'width_cm' => 120, 'height_cm' => 80]))->medidas());
        $this->assertNull((new QuoteLine(['shape' => 'rectangulo']))->medidas());
    }

    public function test_los_detalles_de_un_espejo_completo(): void
    {
        $linea = new QuoteLine([
            'material_name' => 'Espejo luna 4 mm', 'shape' => 'rectangulo', 'width_cm' => 100, 'height_cm' => 60,
            'frame_line' => 'economico', 'frame_tone' => 'negro', 'installed' => true,
        ]);

        $this->assertSame([
            'Espejo luna 4 mm',
            'Medidas: 100 × 60 cm',
            'Forma: Rectángulo',
            'Marco: Económico, negro',
            'Instalación incluida',
        ], $linea->detalles());
    }

    public function test_los_detalles_de_un_circulo_sin_marco_ni_instalacion(): void
    {
        $linea = new QuoteLine(['material_name' => 'Policarbonato azul 3 mm', 'shape' => 'circulo', 'width_cm' => 50, 'installed' => false]);

        $this->assertSame(['Policarbonato azul 3 mm', 'Medidas: diámetro 50 cm', 'Forma: Círculo'], $linea->detalles());
    }

    public function test_un_producto_con_asesor_solo_muestra_las_medidas_aproximadas(): void
    {
        $linea = new QuoteLine(['category' => 'mosquiteros', 'shape' => 'rectangulo', 'width_cm' => 120, 'height_cm' => 150]);

        $this->assertSame(['Medidas aproximadas: 120 × 150 cm'], $linea->detalles());
    }

    public function test_un_producto_con_asesor_sin_medidas_no_tiene_detalles(): void
    {
        $this->assertSame([], (new QuoteLine(['category' => 'ventanas']))->detalles());
    }
}
