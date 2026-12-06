<?php

namespace Tests\Feature;

use App\Models\Image;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ConCatalogoDePrueba;
use Tests\Concerns\ConFotosDePrueba;
use Tests\TestCase;

/**
 * Fotos de referencia en las cotizaciones: hasta 3 por cotización, solo JPG o PNG, máximo 2 MB cada una,
 * guardadas en el disco privado y visibles solo para el cliente dueño y para el administrador.
 */
class FotosDeCotizacionTest extends TestCase
{
    use ConCatalogoDePrueba;
    use ConFotosDePrueba;
    use RefreshDatabase;

    private User $cliente;

    private User $otroCliente;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');

        $this->crearCatalogoDePrueba();
        $this->cliente = User::factory()->create();
        $this->otroCliente = User::factory()->create();
        $this->admin = User::factory()->admin()->create();
    }

    private function crearCotizacionConFotos(array $fotos)
    {
        return $this->actingAs($this->cliente)->post(route('quotes.store'), [
            'lines' => [$this->lineaDeEspejo()],
            'photos' => $fotos,
        ]);
    }

    // ---- Formulario ---------------------------------------------------------------------------

    public function test_el_formulario_de_cotizacion_permite_adjuntar_fotos(): void
    {
        $this->actingAs($this->cliente)
            ->get(route('quotes.create'))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="photos[]"', false)
            ->assertSee('accept="image/jpeg,image/png"', false)
            ->assertSee('hasta 3 fotos');
    }

    // ---- Carga (POST válido) ------------------------------------------------------------------

    public function test_el_cliente_adjunta_fotos_al_crear_la_cotizacion(): void
    {
        $respuesta = $this->crearCotizacionConFotos([$this->archivoPng('espejo.png'), $this->archivoJpg('pared.jpg')]);

        $quote = Quote::firstOrFail();
        $respuesta->assertRedirect(route('quotes.show', $quote));

        $this->assertCount(2, $quote->images);
        $this->assertSame(['espejo.png', 'pared.jpg'], $quote->images->pluck('original_name')->all());

        foreach ($quote->images as $foto) {
            $this->assertSame(Quote::class, $foto->imageable_type);
            $this->assertSame($quote->id, $foto->imageable_id);
            $this->assertStringStartsWith("cotizaciones/{$quote->id}/", $foto->path);
            $this->assertMatchesRegularExpression('/\.(jpe?g|png)$/', $foto->path);
            Storage::disk('local')->assertExists($foto->path);
            // Privado: nunca en el disco público (el que se sirve en /storage).
            Storage::disk('public')->assertMissing($foto->path);
        }
    }

    public function test_el_nombre_guardado_es_aleatorio_y_no_el_que_manda_el_cliente(): void
    {
        $this->crearCotizacionConFotos([$this->archivoPng('../../../public/index.php.png')]);

        $foto = Image::firstOrFail();

        $this->assertStringNotContainsString('index', $foto->path);
        $this->assertStringNotContainsString('..', $foto->path);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_las_fotos_son_opcionales(): void
    {
        $this->actingAs($this->cliente)
            ->post(route('quotes.store'), ['lines' => [$this->lineaDeEspejo()]])
            ->assertRedirect(route('quotes.show', Quote::firstOrFail()));

        $this->assertSame(0, Image::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_el_cliente_agrega_fotos_a_una_cotizacion_pendiente(): void
    {
        [$quote] = $this->cotizacionConFotos($this->cliente, 1);

        $this->actingAs($this->cliente)
            ->post(route('quotes.photos.store', $quote), ['photos' => [$this->archivoJpg(), $this->archivoPng()]])
            ->assertRedirect(route('quotes.show', $quote))
            ->assertSessionHas('status', 'fotos-agregadas');

        $this->assertSame(3, $quote->images()->count());
        $this->assertCount(3, Storage::disk('local')->allFiles());
    }

    public function test_agregar_fotos_sin_elegir_ninguna_da_error(): void
    {
        [$quote] = $this->cotizacionConFotos($this->cliente, 1);

        $this->actingAs($this->cliente)
            ->post(route('quotes.photos.store', $quote), [])
            ->assertSessionHasErrors(['photos' => 'Elige al menos una foto.']);

        $this->assertSame(1, $quote->images()->count());
    }

    // ---- Carga inválida (POST con datos incorrectos) ------------------------------------------

    public function test_no_se_aceptan_mas_de_tres_fotos_al_crear_la_cotizacion(): void
    {
        $this->crearCotizacionConFotos([$this->archivoPng('a.png'), $this->archivoPng('b.png'), $this->archivoPng('c.png'), $this->archivoPng('d.png')])
            ->assertSessionHasErrors(['photos' => 'Puedes adjuntar hasta 3 fotos por cotización.']);

        // Nada se guarda a medias: ni la cotización, ni las filas, ni los archivos.
        $this->assertSame(0, Quote::count());
        $this->assertSame(0, Image::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_el_limite_de_tres_cuenta_las_fotos_que_la_cotizacion_ya_tiene(): void
    {
        [$quote] = $this->cotizacionConFotos($this->cliente, 2);

        $this->actingAs($this->cliente)
            ->post(route('quotes.photos.store', $quote), ['photos' => [$this->archivoPng('a.png'), $this->archivoPng('b.png')]])
            ->assertSessionHasErrors(['photos' => 'Esta cotización ya tiene 2 fotos: solo puedes agregar 1 más.']);

        $this->assertSame(2, $quote->images()->count());
        $this->assertCount(2, Storage::disk('local')->allFiles());
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function archivosQueNoSonJpgNiPng(): array
    {
        return [
            'un PDF' => ['contrato.pdf', "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n"],
            'un texto con nombre de imagen' => ['foto.png', 'esto no es una imagen'],
            'un script PHP disfrazado de PNG' => ['shell.png', "<?php echo 'hola'; ?>"],
            'un SVG con script' => ['logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
            'un SVG disfrazado de PNG' => ['logo.png', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'],
        ];
    }

    #[DataProvider('archivosQueNoSonJpgNiPng')]
    public function test_solo_se_aceptan_fotos_jpg_o_png(string $nombre, string $contenido): void
    {
        $archivo = $this->archivoConContenido($nombre, $contenido);

        $this->crearCotizacionConFotos([$archivo])
            ->assertSessionHasErrors(['photos.0' => 'Solo se aceptan fotos JPG o PNG.']);

        $this->assertSame(0, Quote::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_un_gif_real_tampoco_se_acepta(): void
    {
        $gif = $this->archivoConContenido('animacion.gif', $this->bytesDeGif());

        $this->crearCotizacionConFotos([$gif])
            ->assertSessionHasErrors(['photos.0' => 'Solo se aceptan fotos JPG o PNG.']);

        $this->assertSame(0, Image::count());
    }

    public function test_una_foto_de_exactamente_2_mb_se_acepta(): void
    {
        $this->crearCotizacionConFotos([$this->archivoPngDeTamano(2 * 1024 * 1024)])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, Image::count());
    }

    public function test_una_foto_que_pasa_de_2_mb_se_rechaza(): void
    {
        $this->crearCotizacionConFotos([$this->archivoPngDeTamano(2 * 1024 * 1024 + 1)])
            ->assertSessionHasErrors(['photos.0' => 'Cada foto puede pesar hasta 2 MB.']);

        $this->assertSame(0, Quote::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_una_foto_que_php_no_alcanza_a_recibir_da_un_aviso_en_espanol(): void
    {
        $aviso = 'No pudimos subir una de las fotos. Revisa que sea JPG o PNG y que no pese más de 2 MB.';

        $this->crearCotizacionConFotos([$this->archivoQuePhpNoRecibio()])
            ->assertSessionHasErrors(['photos.0' => $aviso]);
        $this->assertSame(0, Quote::count());

        [$quote] = $this->cotizacionConFotos($this->cliente, 1);
        $this->actingAs($this->cliente)
            ->post(route('quotes.photos.store', $quote), ['photos' => [$this->archivoQuePhpNoRecibio()]])
            ->assertSessionHasErrors(['photos.0' => $aviso]);
        $this->assertSame(1, $quote->images()->count());
    }

    public function test_agregar_una_foto_invalida_no_cambia_la_cotizacion(): void
    {
        [$quote] = $this->cotizacionConFotos($this->cliente, 1);
        $archivo = $this->archivoConContenido('x.png', 'no soy imagen');

        $this->actingAs($this->cliente)
            ->post(route('quotes.photos.store', $quote), ['photos' => [$archivo]])
            ->assertSessionHasErrors(['photos.0' => 'Solo se aceptan fotos JPG o PNG.']);

        $this->assertSame(1, $quote->images()->count());
    }

    // ---- Mostrar, listar y descargar (GET) ----------------------------------------------------

    public function test_el_cliente_ve_sus_fotos_en_el_detalle_de_la_cotizacion(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 2);

        $this->actingAs($this->cliente)
            ->get(route('quotes.show', $quote))
            ->assertOk()
            ->assertSee('Fotos de referencia')
            ->assertSee('foto-1.png')
            ->assertSee('foto-2.png')
            ->assertSee(route('quotes.photos.show', [$quote, $fotos[0]]), false)
            ->assertSee(route('quotes.photos.download', [$quote, $fotos[1]]), false)
            ->assertSee('Quitar');
    }

    public function test_el_dueno_abre_la_foto_con_su_contenido_y_tipo_correctos(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);

        $respuesta = $this->actingAs($this->cliente)->get(route('quotes.photos.show', [$quote, $fotos[0]]));

        $respuesta->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('inline', $respuesta->headers->get('Content-Disposition'));
        $this->assertSame($this->bytesDePng(), $respuesta->streamedContent());
    }

    public function test_el_dueno_descarga_la_foto_con_el_nombre_original(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);

        $respuesta = $this->actingAs($this->cliente)->get(route('quotes.photos.download', [$quote, $fotos[0]]));

        $respuesta->assertOk();
        $this->assertStringContainsString('attachment', $respuesta->headers->get('Content-Disposition'));
        $this->assertStringContainsString('foto-1.png', $respuesta->headers->get('Content-Disposition'));
        $this->assertSame($this->bytesDePng(), $respuesta->streamedContent());
    }

    public function test_el_administrador_ve_y_descarga_las_fotos_de_cualquier_cliente(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);

        $this->actingAs($this->admin)->get(route('quotes.photos.show', [$quote, $fotos[0]]))->assertOk();
        $this->actingAs($this->admin)->get(route('quotes.photos.download', [$quote, $fotos[0]]))->assertOk();
    }

    public function test_el_administrador_ve_las_fotos_en_el_detalle_sin_poder_editarlas(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 2);

        $this->actingAs($this->admin)
            ->get(route('admin.quotes.show', $quote))
            ->assertOk()
            ->assertSee('Fotos de referencia')
            ->assertSee(route('quotes.photos.show', [$quote, $fotos[0]]), false)
            ->assertSee('Descargar')
            ->assertDontSee('Quitar')
            ->assertDontSee('Subir fotos');
    }

    public function test_el_administrador_sigue_viendo_las_fotos_de_una_cotizacion_cancelada(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);
        $quote->cancelar();

        $this->actingAs($this->admin)->get(route('quotes.photos.show', [$quote->id, $fotos[0]]))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.quotes.show', $quote->id))->assertOk()->assertSee('foto-1.png');
    }

    public function test_el_cliente_ya_no_ve_las_fotos_de_una_cotizacion_que_cancelo(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);
        $quote->cancelar();

        $this->actingAs($this->cliente)->get(route('quotes.photos.show', [$quote->id, $fotos[0]]))->assertForbidden();
    }

    public function test_el_detalle_ofrece_agregar_fotos_solo_si_caben_mas_y_la_cotizacion_esta_pendiente(): void
    {
        [$conLugar] = $this->cotizacionConFotos($this->cliente, 2);
        [$llena] = $this->cotizacionConFotos($this->cliente, 3);
        [$respondida] = $this->cotizacionConFotos($this->cliente, 1, 'respondida');

        // Se comprueba por el botón visible: la URL de "store" es prefijo de la de cada foto y aparecería siempre.
        $this->actingAs($this->cliente)->get(route('quotes.show', $conLugar))->assertSee('Subir fotos');
        $this->actingAs($this->cliente)->get(route('quotes.show', $llena))->assertDontSee('Subir fotos')->assertSee('Quitar');
        $this->actingAs($this->cliente)->get(route('quotes.show', $respondida))->assertDontSee('Subir fotos')->assertDontSee('Quitar');
    }

    // ---- Acceso no autorizado -----------------------------------------------------------------

    public function test_un_visitante_es_enviado_a_iniciar_sesion_en_todas_las_rutas_de_fotos(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);

        $this->get(route('quotes.photos.show', [$quote, $fotos[0]]))->assertRedirect(route('login'));
        $this->get(route('quotes.photos.download', [$quote, $fotos[0]]))->assertRedirect(route('login'));
        $this->post(route('quotes.photos.store', $quote), ['photos' => [$this->archivoPng()]])->assertRedirect(route('login'));
        $this->delete(route('quotes.photos.destroy', [$quote, $fotos[0]]))->assertRedirect(route('login'));

        $this->assertSame(1, $quote->images()->count());
        Storage::disk('local')->assertExists($fotos[0]->path);
    }

    public function test_un_usuario_sin_correo_verificado_no_llega_a_las_fotos(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);
        $sinVerificar = User::factory()->unverified()->create();

        $this->actingAs($sinVerificar)->get(route('quotes.photos.show', [$quote, $fotos[0]]))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_otro_cliente_no_puede_ver_ni_descargar_la_foto(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);

        $this->actingAs($this->otroCliente)->get(route('quotes.photos.show', [$quote, $fotos[0]]))->assertForbidden();
        $this->actingAs($this->otroCliente)->get(route('quotes.photos.download', [$quote, $fotos[0]]))->assertForbidden();
    }

    public function test_otro_cliente_no_puede_agregar_ni_eliminar_fotos(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);

        $this->actingAs($this->otroCliente)
            ->post(route('quotes.photos.store', $quote), ['photos' => [$this->archivoPng()]])
            ->assertForbidden();
        $this->actingAs($this->otroCliente)
            ->delete(route('quotes.photos.destroy', [$quote, $fotos[0]]))
            ->assertForbidden();

        $this->assertSame(1, $quote->images()->count());
        Storage::disk('local')->assertExists($fotos[0]->path);
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_una_foto_de_otra_cotizacion_no_se_abre_cambiando_el_id_de_la_url(): void
    {
        [$quoteA] = $this->cotizacionConFotos($this->cliente, 1);
        [$quoteB, $fotosB] = $this->cotizacionConFotos($this->cliente, 1);

        // Aunque sea el mismo dueño, la foto de B no existe dentro de A.
        $this->actingAs($this->cliente)->get(route('quotes.photos.show', [$quoteA, $fotosB[0]]))->assertNotFound();
        $this->actingAs($this->cliente)->delete(route('quotes.photos.destroy', [$quoteA, $fotosB[0]]))->assertNotFound();

        $this->assertSame(1, $quoteB->images()->count());
    }

    public function test_un_cliente_no_abre_la_foto_ajena_usando_una_cotizacion_propia(): void
    {
        [$propia] = $this->cotizacionConFotos($this->cliente, 1);
        [, $fotosAjenas] = $this->cotizacionConFotos($this->otroCliente, 1);

        $this->actingAs($this->cliente)->get(route('quotes.photos.show', [$propia, $fotosAjenas[0]]))->assertNotFound();
    }

    public function test_las_fotos_no_se_pueden_pedir_por_una_url_directa_del_disco(): void
    {
        [, $fotos] = $this->cotizacionConFotos($this->cliente, 1);

        $respuesta = $this->actingAs($this->cliente)->get('/storage/'.$fotos[0]->path);

        $this->assertContains($respuesta->getStatusCode(), [403, 404]);
        Storage::disk('public')->assertMissing($fotos[0]->path);
    }

    public function test_no_se_agregan_fotos_a_una_cotizacion_que_el_cliente_cancelo(): void
    {
        [$quote] = $this->cotizacionConFotos($this->cliente, 1);
        $quote->cancelar();

        $this->actingAs($this->cliente)
            ->post(route('quotes.photos.store', $quote->id), ['photos' => [$this->archivoPng()]])
            ->assertNotFound();
    }

    // ---- Eliminar y reemplazar (DELETE) -------------------------------------------------------

    public function test_el_cliente_elimina_una_foto_de_su_cotizacion_pendiente(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 2);

        $this->actingAs($this->cliente)
            ->delete(route('quotes.photos.destroy', [$quote, $fotos[0]]))
            ->assertRedirect(route('quotes.show', $quote))
            ->assertSessionHas('status', 'foto-eliminada');

        $this->assertDatabaseMissing('images', ['id' => $fotos[0]->id]);
        $this->assertDatabaseHas('images', ['id' => $fotos[1]->id]);
        Storage::disk('local')->assertMissing($fotos[0]->path);
        Storage::disk('local')->assertExists($fotos[1]->path);
    }

    public function test_para_reemplazar_una_foto_se_elimina_y_se_sube_otra_aunque_la_cotizacion_estuviera_llena(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 3);

        // Llena: no cabe una cuarta.
        $this->actingAs($this->cliente)
            ->post(route('quotes.photos.store', $quote), ['photos' => [$this->archivoJpg('nueva.jpg')]])
            ->assertSessionHasErrors(['photos' => 'Esta cotización ya tiene el máximo de 3 fotos. Elimina alguna para agregar otra.']);

        $this->actingAs($this->cliente)->delete(route('quotes.photos.destroy', [$quote, $fotos[0]]));
        $this->actingAs($this->cliente)
            ->post(route('quotes.photos.store', $quote), ['photos' => [$this->archivoJpg('nueva.jpg')]])
            ->assertRedirect(route('quotes.show', $quote));

        $quote->refresh();
        $this->assertSame(3, $quote->images()->count());
        $this->assertContains('nueva.jpg', $quote->images()->pluck('original_name')->all());
        $this->assertNotContains('foto-1.png', $quote->images()->pluck('original_name')->all());
        $this->assertCount(3, Storage::disk('local')->allFiles());
    }

    public function test_no_se_modifican_las_fotos_de_una_cotizacion_ya_respondida(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1, 'respondida');

        $this->actingAs($this->cliente)->delete(route('quotes.photos.destroy', [$quote, $fotos[0]]))->assertForbidden();
        $this->actingAs($this->cliente)
            ->post(route('quotes.photos.store', $quote), ['photos' => [$this->archivoPng()]])
            ->assertForbidden();

        $this->assertSame(1, $quote->images()->count());
        Storage::disk('local')->assertExists($fotos[0]->path);
    }

    public function test_el_administrador_no_agrega_ni_elimina_fotos_de_los_clientes(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 1);

        $this->actingAs($this->admin)->delete(route('quotes.photos.destroy', [$quote, $fotos[0]]))->assertForbidden();
        $this->actingAs($this->admin)
            ->post(route('quotes.photos.store', $quote), ['photos' => [$this->archivoPng()]])
            ->assertForbidden();

        $this->assertSame(1, $quote->images()->count());
    }

    public function test_cancelar_la_cotizacion_conserva_sus_fotos_como_registro(): void
    {
        [$quote, $fotos] = $this->cotizacionConFotos($this->cliente, 2);

        $quote->cancelar();

        $this->assertSame(2, Image::where('imageable_id', $quote->id)->count());
        Storage::disk('local')->assertExists($fotos[0]->path);
    }
}
