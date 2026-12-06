<?php

namespace App\Services;

use App\Models\Image;
use App\Models\Quote;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Fotos de referencia de una cotización (por ejemplo, la pared donde irá el espejo).
 *
 * Los archivos van al disco "local" (storage/app/private), que no se sirve por URL: la única forma de
 * verlos es la ruta de FotoDeCotizacionController, que revisa QuotePolicy. El disco se fija aquí y no
 * se toma de FILESYSTEM_DISK para que un cambio de configuración no pueda dejarlas públicas.
 */
class FotosDeCotizacion
{
    public const DISCO = 'local';

    public const MAX_FOTOS = 3;

    /** Peso máximo por foto, en kilobytes: es lo que mide la regla "max" de Laravel. */
    public const MAX_KB = 2048;

    /**
     * Reglas de cada archivo; las usan los dos formularios que reciben fotos. "image" descarta lo que no sea
     * imagen (también SVG, que puede llevar scripts) y "mimes" deja pasar solo JPG y PNG. Las dos miran el
     * contenido real del archivo, no la extensión del nombre. "bail" detiene la revisión en el primer fallo.
     */
    public const REGLAS_DE_ARCHIVO = ['bail', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:'.self::MAX_KB];

    /**
     * Cuántas fotos más caben en la cotización.
     */
    public function lugaresLibres(Quote $quote): int
    {
        return max(0, self::MAX_FOTOS - $quote->images()->count());
    }

    /**
     * Guarda las fotos y las asocia a la cotización mediante la relación polimórfica.
     *
     * Si algo falla a la mitad no quedan archivos huérfanos: se borran los que ya se habían escrito.
     *
     * @param  array<int, UploadedFile>  $archivos  Ya validados por el FormRequest.
     *
     * @throws ValidationException si, con otra petición en paralelo, la cotización llegaría a más de 3 fotos.
     */
    public function guardar(Quote $quote, array $archivos): void
    {
        if ($archivos === []) {
            return;
        }

        $guardadas = [];

        try {
            $quote->getConnection()->transaction(function () use ($quote, $archivos, &$guardadas) {
                // Se bloquea la fila de la cotización mientras se cuenta: dos subidas simultáneas no pueden
                // sumar más de 3 (el FormRequest ya lo revisó, esto cubre la carrera entre dos peticiones).
                Quote::query()->whereKey($quote->getKey())->lockForUpdate()->first();

                if ($quote->images()->count() + count($archivos) > self::MAX_FOTOS) {
                    throw ValidationException::withMessages([
                        'photos' => 'Una cotización admite hasta '.self::MAX_FOTOS.' fotos.',
                    ]);
                }

                foreach ($archivos as $archivo) {
                    // store() pone un nombre aleatorio y la extensión sale del contenido real del archivo,
                    // nunca del nombre que mandó el cliente.
                    $ruta = $archivo->store("cotizaciones/{$quote->getKey()}", self::DISCO);

                    if ($ruta === false) {
                        throw new \RuntimeException('No se pudo guardar la foto en el disco.');
                    }

                    $guardadas[] = $ruta;

                    $quote->images()->create([
                        'path' => $ruta,
                        'original_name' => Str::limit($archivo->getClientOriginalName(), 255, ''),
                    ]);
                }
            });
        } catch (Throwable $error) {
            Storage::disk(self::DISCO)->delete($guardadas);

            throw $error;
        }
    }

    /** Borra la fila y el archivo de la foto. */
    public function eliminar(Image $foto): void
    {
        $foto->delete();

        Storage::disk(self::DISCO)->delete($foto->path);
    }
}
