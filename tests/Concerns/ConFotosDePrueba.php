<?php

namespace Tests\Concerns;

use App\Models\Image;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fotos de prueba para las cotizaciones. Son imágenes reales (un píxel) guardadas como texto,
 * así las pruebas no dependen de que PHP tenga la extensión GD instalada.
 */
trait ConFotosDePrueba
{
    private const PNG_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQImWM4oaEBAALUARlQTaISAAAAAElFTkSuQmCC';

    private const JPG_BASE64 = '/9j/4AAQSkZJRgABAQEAYABgAAD//gA7Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBxdWFsaXR5ID0gOTAK/9sAQwADAgIDAgIDAwMDBAMDBAUIBQUEBAUKBwcGCAwKDAwLCgsLDQ4SEA0OEQ4LCxAWEBETFBUVFQwPFxgWFBgSFBUU/9sAQwEDBAQFBAUJBQUJFA0LDRQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQUFBQU/8AAEQgAAQABAwERAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A8Ur83P7VP//Z';

    protected function bytesDePng(): string
    {
        return base64_decode(self::PNG_BASE64);
    }

    /** Un PNG válido al que se le agrega relleno al final hasta llegar al tamaño pedido (sigue detectándose como PNG). */
    protected function bytesDePngDeTamano(int $bytes): string
    {
        $png = $this->bytesDePng();

        return $png.str_repeat("\0", max(0, $bytes - strlen($png)));
    }

    /**
     * Un archivo subido de verdad (con archivo temporal real), no uno de UploadedFile::fake(): el falso
     * deduce el tipo MIME del nombre, y aquí hay que comprobar que el servidor lo deduce del contenido.
     */
    protected function archivoConContenido(string $nombre, string $contenido): UploadedFile
    {
        $ruta = tempnam(sys_get_temp_dir(), 'rome-foto-');
        file_put_contents($ruta, $contenido);

        $this->beforeApplicationDestroyed(function () use ($ruta) {
            @unlink($ruta);
        });

        // El último argumento (test) deja usar el archivo sin que haya pasado por una subida HTTP real.
        return new UploadedFile($ruta, $nombre, null, null, true);
    }

    /**
     * Lo que Laravel recibe cuando el archivo pasa de upload_max_filesize: PHP descarta el contenido y solo
     * deja el código de error. La validación de tamaño ("max") ni siquiera llega a ejecutarse.
     */
    protected function archivoQuePhpNoRecibio(string $nombre = 'enorme.png'): UploadedFile
    {
        return new UploadedFile(tempnam(sys_get_temp_dir(), 'rome-foto-'), $nombre, 'image/png', UPLOAD_ERR_INI_SIZE, true);
    }

    protected function archivoPng(string $nombre = 'foto.png'): UploadedFile
    {
        return $this->archivoConContenido($nombre, $this->bytesDePng());
    }

    protected function archivoJpg(string $nombre = 'foto.jpg'): UploadedFile
    {
        return $this->archivoConContenido($nombre, base64_decode(self::JPG_BASE64));
    }

    protected function archivoPngDeTamano(int $bytes, string $nombre = 'grande.png'): UploadedFile
    {
        return $this->archivoConContenido($nombre, $this->bytesDePngDeTamano($bytes));
    }

    /** Contenido de un GIF de un píxel. */
    protected function bytesDeGif(): string
    {
        return base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');
    }

    /**
     * Una cotización del cliente con fotos ya guardadas en el disco privado, como las dejaría el servidor.
     *
     * @return array{0: Quote, 1: array<int, Image>}
     */
    protected function cotizacionConFotos(User $cliente, int $cantidad = 1, string $estado = 'pendiente'): array
    {
        $quote = Quote::factory()->for($cliente)->create(['status' => $estado]);
        $fotos = [];

        for ($i = 1; $i <= $cantidad; $i++) {
            $ruta = "cotizaciones/{$quote->id}/".Str::random(20).'.png';
            Storage::disk('local')->put($ruta, $this->bytesDePng());
            $fotos[] = $quote->images()->create(['path' => $ruta, 'original_name' => "foto-{$i}.png"]);
        }

        return [$quote, $fotos];
    }
}
