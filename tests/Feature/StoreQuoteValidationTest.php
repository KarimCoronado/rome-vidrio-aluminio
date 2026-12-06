<?php

namespace Tests\Feature;

use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ConCatalogoDePrueba;
use Tests\TestCase;

/**
 * Cada regla de StoreQuoteRequest: con un dato inválido la cotización NO se guarda y el error
 * aparece en el campo correcto; con datos en el límite sí se guarda.
 */
class StoreQuoteValidationTest extends TestCase
{
    use ConCatalogoDePrueba;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->crearCatalogoDePrueba();
        $this->actingAs(User::factory()->create());
    }

    /** Los datos que dependen de materiales creados en cada prueba se piden con una clave: "@vidrio", "@inactivo"... */
    private function resolver(array $cambios): array
    {
        $materiales = [
            '@espejo' => $this->espejo->id,
            '@vidrio' => $this->vidrio->id,
            '@inactivo' => $this->espejoInactivo->id,
            '@sinPrecio' => $this->espejoSinPrecio->id,
        ];

        return array_map(fn ($valor) => is_string($valor) && isset($materiales[$valor]) ? $materiales[$valor] : $valor, $cambios);
    }

    private function enviar(array $lineas): \Illuminate\Testing\TestResponse
    {
        return $this->post(route('quotes.store'), ['lines' => $lineas]);
    }

    private function assertRechazada(\Illuminate\Testing\TestResponse $respuesta, string $campo): void
    {
        $respuesta->assertSessionHasErrors($campo);
        $this->assertSame(0, Quote::count(), 'No debía guardarse la cotización.');
    }

    public static function lineasDeEspejoInvalidas(): array
    {
        return [
            'sin forma' => [['shape' => null], 'lines.0.shape'],
            'forma desconocida' => [['shape' => 'triangulo'], 'lines.0.shape'],
            'sin ancho' => [['width_cm' => null], 'lines.0.width_cm'],
            'rectángulo sin alto' => [['height_cm' => null], 'lines.0.height_cm'],
            'ancho menor al mínimo' => [['width_cm' => 9], 'lines.0.width_cm'],
            'alto menor al mínimo' => [['height_cm' => 9], 'lines.0.height_cm'],
            'ancho mayor al máximo' => [['width_cm' => 301], 'lines.0.width_cm'],
            'ancho con decimales' => [['width_cm' => '12.5'], 'lines.0.width_cm'],
            'ancho con letras' => [['width_cm' => 'diez'], 'lines.0.width_cm'],
            'lado corto de más de 180' => [['width_cm' => 181, 'height_cm' => 250], 'lines.0.width_cm'],
            'lado corto de más de 180 con las medidas al revés' => [['width_cm' => 250, 'height_cm' => 181], 'lines.0.width_cm'],
            'cuadrado de más de 180' => [['shape' => 'cuadrado', 'width_cm' => 181, 'height_cm' => null], 'lines.0.width_cm'],
            'círculo sin diámetro' => [['shape' => 'circulo', 'width_cm' => null, 'height_cm' => null], 'lines.0.width_cm'],
            'sin material' => [['material_id' => null], 'lines.0.material_id'],
            'material inexistente' => [['material_id' => 99999], 'lines.0.material_id'],
            'material con texto' => [['material_id' => 'abc'], 'lines.0.material_id'],
            'material de otro tipo' => [['material_id' => '@vidrio'], 'lines.0.material_id'],
            'material inactivo' => [['material_id' => '@inactivo'], 'lines.0.material_id'],
            'material sin precio' => [['material_id' => '@sinPrecio'], 'lines.0.material_id'],
            'marco en un círculo' => [['shape' => 'circulo', 'width_cm' => 50, 'frame_line' => 'economico', 'frame_tone' => 'negro'], 'lines.0.frame_line'],
            'marco sin tono' => [['frame_line' => 'economico'], 'lines.0.frame_tone'],
            'línea de marco desconocida' => [['frame_line' => 'lujo', 'frame_tone' => 'negro'], 'lines.0.frame_line'],
            'tono de marco desconocido' => [['frame_line' => 'economico', 'frame_tone' => 'rojo'], 'lines.0.frame_tone'],
            'sin piezas' => [['quantity' => null], 'lines.0.quantity'],
            'cero piezas' => [['quantity' => 0], 'lines.0.quantity'],
            'demasiadas piezas' => [['quantity' => 100], 'lines.0.quantity'],
            'piezas con texto' => [['quantity' => 'dos'], 'lines.0.quantity'],
            'notas de más de 255 caracteres' => [['notes' => str_repeat('a', 256)], 'lines.0.notes'],
            'instalación con valor raro' => [['installed' => 'quizás'], 'lines.0.installed'],
            'producto desconocido' => [['category' => 'helicopteros'], 'lines.0.category'],
            'sin producto' => [['category' => null], 'lines.0.category'],
        ];
    }

    #[DataProvider('lineasDeEspejoInvalidas')]
    public function test_una_linea_de_espejo_invalida_no_se_guarda(array $cambios, string $campo): void
    {
        $this->assertRechazada($this->enviar([$this->lineaDeEspejo($this->resolver($cambios))]), $campo);
    }

    public static function lineasDeMarcoInvalidas(): array
    {
        return [
            'sin línea de marco' => [['frame_line' => null, 'frame_tone' => null], 'lines.0.frame_line'],
            'forma que los marcos no admiten' => [['shape' => 'circulo', 'width_cm' => 50, 'frame_line' => null], 'lines.0.shape'],
            'con instalación' => [['installed' => '1'], 'lines.0.installed'],
            'con material de espejo' => [['material_id' => '@espejo'], 'lines.0.material_id'],
        ];
    }

    #[DataProvider('lineasDeMarcoInvalidas')]
    public function test_una_linea_de_marco_invalida_no_se_guarda(array $cambios, string $campo): void
    {
        $this->assertRechazada($this->enviar([$this->lineaDeMarco($this->resolver($cambios))]), $campo);
    }

    public static function lineasDePolicarbonatoInvalidas(): array
    {
        return [
            'con marco' => [['frame_line' => 'economico', 'frame_tone' => 'negro'], 'lines.0.frame_line'],
            'con material de vidrio' => [['material_id' => '@vidrio'], 'lines.0.material_id'],
        ];
    }

    #[DataProvider('lineasDePolicarbonatoInvalidas')]
    public function test_una_linea_de_policarbonato_invalida_no_se_guarda(array $cambios, string $campo): void
    {
        $this->assertRechazada($this->enviar([$this->lineaDePolicarbonato($this->resolver($cambios))]), $campo);
    }

    public static function lineasConAsesorInvalidas(): array
    {
        return [
            'sin notas' => [['notes' => null], 'lines.0.notes'],
            'solo el ancho' => [['width_cm' => 100], 'lines.0.height_cm'],
            'solo el alto' => [['height_cm' => 100], 'lines.0.width_cm'],
            'medida menor al mínimo' => [['width_cm' => 5, 'height_cm' => 100], 'lines.0.width_cm'],
        ];
    }

    #[DataProvider('lineasConAsesorInvalidas')]
    public function test_una_linea_con_asesor_invalida_no_se_guarda(array $cambios, string $campo): void
    {
        $this->assertRechazada($this->enviar([$this->lineaConAsesor($cambios)]), $campo);
    }

    public function test_sin_productos_no_se_guarda(): void
    {
        $this->assertRechazada($this->post(route('quotes.store'), []), 'lines');
        $this->assertRechazada($this->post(route('quotes.store'), ['lines' => []]), 'lines');
    }

    public function test_los_productos_deben_venir_como_arreglo(): void
    {
        $this->assertRechazada($this->post(route('quotes.store'), ['lines' => 'espejos']), 'lines');
        $this->assertRechazada($this->post(route('quotes.store'), ['lines' => ['espejos']]), 'lines.0');
    }

    public function test_una_cotizacion_admite_hasta_diez_productos(): void
    {
        $this->assertRechazada($this->enviar(array_fill(0, 11, $this->lineaDeEspejo())), 'lines');

        $this->enviar(array_fill(0, 10, $this->lineaDeEspejo()))->assertSessionHasNoErrors();
        $this->assertSame(10, Quote::first()->lines()->count());
    }

    public function test_las_notas_generales_tienen_limite(): void
    {
        $respuesta = $this->post(route('quotes.store'), ['lines' => [$this->lineaDeEspejo()], 'notes' => str_repeat('a', 1001)]);

        $this->assertRechazada($respuesta, 'notes');
    }

    public function test_un_error_en_una_linea_senala_la_linea_correcta(): void
    {
        $respuesta = $this->enviar([$this->lineaDeEspejo(), $this->lineaDeEspejo(['width_cm' => 5])]);

        $respuesta->assertSessionHasErrors('lines.1.width_cm');
        $respuesta->assertSessionDoesntHaveErrors('lines.0.width_cm');
    }

    public static function lineasEnElLimite(): array
    {
        return [
            'medida mínima' => [['width_cm' => 10, 'height_cm' => 10]],
            'hoja completa de 180 × 300' => [['width_cm' => 180, 'height_cm' => 300]],
            'hoja completa girada de 300 × 180' => [['width_cm' => 300, 'height_cm' => 180]],
            'cuadrado de 180' => [['shape' => 'cuadrado', 'width_cm' => 180, 'height_cm' => null]],
            'círculo de 180' => [['shape' => 'circulo', 'width_cm' => 180, 'height_cm' => null]],
            'media luna con instalación' => [['shape' => 'media_luna', 'installed' => '1']],
            'con marco de lujo' => [['frame_line' => 'semi_lujo', 'frame_tone' => 'blanco']],
            'con marco y instalación' => [['frame_line' => 'economico', 'frame_tone' => 'negro', 'installed' => '1']],
            'con 99 piezas' => [['quantity' => 99]],
            'con notas de 255 caracteres' => [['notes' => str_repeat('a', 255)]],
        ];
    }

    #[DataProvider('lineasEnElLimite')]
    public function test_una_linea_de_espejo_en_el_limite_si_se_guarda(array $cambios): void
    {
        $this->enviar([$this->lineaDeEspejo($cambios)])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame(1, Quote::count());
    }

    public function test_marco_y_policarbonato_validos_se_guardan(): void
    {
        $this->enviar([
            $this->lineaDeMarco(['shape' => 'cuadrado', 'width_cm' => 70, 'height_cm' => null, 'frame_line' => 'semi_lujo']),
            $this->lineaDePolicarbonato(['installed' => '1']),
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Quote::first()->lines()->count());
    }

    public function test_un_producto_con_asesor_valido_se_guarda_con_o_sin_medidas(): void
    {
        $this->enviar([
            $this->lineaConAsesor(),
            $this->lineaConAsesor(['category' => 'ventanas', 'width_cm' => 120, 'height_cm' => 100]),
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Quote::first()->lines()->count());
    }

    public function test_los_mensajes_de_error_estan_en_espanol(): void
    {
        $this->enviar([$this->lineaDeEspejo(['width_cm' => 5])])
            ->assertSessionHasErrors(['lines.0.width_cm' => 'La medida mínima es 10 cm.']);
    }
}
