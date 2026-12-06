<?php

namespace Tests\Feature;

use App\Services\Catalogo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ConCatalogoDePrueba;
use Tests\TestCase;

class CatalogoTest extends TestCase
{
    use ConCatalogoDePrueba;
    use RefreshDatabase;

    public function test_una_categoria_se_busca_por_clave_y_no_por_ruta_de_configuracion(): void
    {
        $this->assertSame('Espejos', Catalogo::categoria('espejos')['nombre']);
        $this->assertNull(Catalogo::categoria('espejos.nombre'));
        $this->assertNull(Catalogo::categoria('helicopteros'));
        $this->assertNull(Catalogo::categoria(''));
    }

    public function test_solo_espejos_marcos_y_policarbonato_tienen_precio_automatico(): void
    {
        $automaticas = collect(Catalogo::categorias())
            ->filter(fn (array $categoria) => Catalogo::esAutomatica($categoria))
            ->keys()
            ->sort()
            ->values()
            ->all();

        $this->assertSame(['espejos', 'marcos', 'policarbonato'], $automaticas);
    }

    public function test_los_materiales_cotizables_excluyen_los_inactivos_y_los_sin_precio(): void
    {
        $this->crearCatalogoDePrueba();

        $ids = Catalogo::materialesCotizables()->keys()->sort()->values()->all();

        $this->assertSame(collect([$this->espejo->id, $this->vidrio->id, $this->policarbonato->id])->sort()->values()->all(), $ids);
    }

    public function test_cada_categoria_ofrece_solo_los_materiales_de_su_tipo(): void
    {
        $this->crearCatalogoDePrueba();

        $formulario = Catalogo::paraFormulario();
        $etiquetas = fn (string $slug) => array_column($formulario['categorias'][$slug]['materiales'], 'etiqueta');

        $this->assertSame(['Espejo luna 4 mm'], $etiquetas('espejos'));
        $this->assertSame(['Vidrio claro 6 mm Transparente'], $etiquetas('marcos'));
        $this->assertSame(['Policarbonato azul 3 mm'], $etiquetas('policarbonato'));
    }

    public function test_los_productos_con_asesor_no_ofrecen_materiales(): void
    {
        $this->crearCatalogoDePrueba();

        $formulario = Catalogo::paraFormulario();

        foreach (['mosquiteros', 'puertas-de-bano', 'canceles-de-bano', 'ventanas'] as $slug) {
            $this->assertFalse($formulario['categorias'][$slug]['automatico'], $slug);
            $this->assertSame([], $formulario['categorias'][$slug]['materiales'], $slug);
        }
    }

    public function test_los_datos_del_formulario_traen_las_reglas_pero_ningun_precio_de_material(): void
    {
        $this->crearCatalogoDePrueba();

        $formulario = Catalogo::paraFormulario();

        $this->assertSame('obligatorio', $formulario['categorias']['marcos']['marco']);
        $this->assertSame('opcional', $formulario['categorias']['espejos']['marco']);
        $this->assertSame('no', $formulario['categorias']['policarbonato']['marco']);
        $this->assertTrue($formulario['categorias']['espejos']['instalacion']);
        $this->assertFalse($formulario['categorias']['marcos']['instalacion']);
        $this->assertSame(['economico' => 'Económico', 'semi_lujo' => 'Semi de lujo'], $formulario['marcos']);
        $this->assertSame(['cuadrado', 'circulo'], $formulario['formasDeUnaMedida']);
        $this->assertSame(['cuadrado', 'rectangulo'], $formulario['formasConMarco']);
        $this->assertEquals(150, $formulario['instalacionPorM2']);

        $json = json_encode($formulario);
        $this->assertStringNotContainsString('450', $json);
        $this->assertStringNotContainsString('"price', $json);
    }
}
