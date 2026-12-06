<?php

namespace App\Http\Requests;

use App\Models\Quote;
use App\Services\FotosDeCotizacion;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Agregar fotos a una cotización que ya existe. Autorizar aquí (y no solo en el controlador) hace que
 * un usuario sin permiso reciba 403 antes de que se lea o valide cualquier archivo.
 */
class StoreQuotePhotosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('managePhotos', $this->route('quote')) ?? false;
    }

    /**
     * El máximo no es fijo: son las 3 que admite la cotización menos las que ya tiene.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'photos' => ['required', 'array', 'min:1', 'max:'.$this->lugaresLibres()],
            'photos.*' => FotosDeCotizacion::REGLAS_DE_ARCHIVO,
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $libres = $this->lugaresLibres();
        $ya = FotosDeCotizacion::MAX_FOTOS - $libres;

        return [
            'photos.required' => 'Elige al menos una foto.',
            'photos.min' => 'Elige al menos una foto.',
            'photos.array' => 'Las fotos no son válidas.',
            'photos.max' => $libres === 0
                ? 'Esta cotización ya tiene el máximo de '.FotosDeCotizacion::MAX_FOTOS.' fotos. Elimina alguna para agregar otra.'
                : "Esta cotización ya tiene {$ya} ".($ya === 1 ? 'foto' : 'fotos').": solo puedes agregar {$libres} más.",
            'photos.*.file' => 'No pudimos subir una de las fotos. Revisa que sea JPG o PNG y que no pese más de 2 MB.',
            // Es la regla que salta cuando el archivo pasa de upload_max_filesize: PHP lo descarta antes de que "max" se ejecute.
            'photos.*.uploaded' => 'No pudimos subir una de las fotos. Revisa que sea JPG o PNG y que no pese más de 2 MB.',
            'photos.*.image' => 'Solo se aceptan fotos JPG o PNG.',
            'photos.*.mimes' => 'Solo se aceptan fotos JPG o PNG.',
            'photos.*.max' => 'Cada foto puede pesar hasta 2 MB.',
        ];
    }

    private function lugaresLibres(): int
    {
        /** @var Quote $quote */
        $quote = $this->route('quote');

        return app(FotosDeCotizacion::class)->lugaresLibres($quote);
    }
}
