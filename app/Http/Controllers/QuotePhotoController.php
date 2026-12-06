<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuotePhotosRequest;
use App\Models\Image;
use App\Models\Quote;
use App\Services\FotosDeCotizacion;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fotos de una cotización. Los archivos están en un disco privado: no tienen URL propia, así que
 * ver o descargar una foto siempre pasa por aquí y por QuotePolicy. Las rutas usan scopeBindings:
 * {image} solo se resuelve entre las fotos de {quote}, y cambiar el id en la URL da 404.
 */
class QuotePhotoController extends Controller
{
    public function store(StoreQuotePhotosRequest $request, Quote $quote, FotosDeCotizacion $fotos): RedirectResponse
    {
        // La autorización ya se revisó en el FormRequest (managePhotos).
        $fotos->guardar($quote, $request->file('photos'));

        return redirect()->route('quotes.show', $quote)->with('status', 'fotos-agregadas');
    }

    /** La foto en línea: es la que se usa dentro de <img>. */
    public function show(Quote $quote, Image $image): StreamedResponse
    {
        Gate::authorize('viewPhotos', $quote);

        return $this->disco()->response($this->rutaExistente($image), $image->original_name, $this->encabezados());
    }

    /** La misma foto como descarga, con el nombre con el que el cliente la subió. */
    public function download(Quote $quote, Image $image): StreamedResponse
    {
        Gate::authorize('viewPhotos', $quote);

        return $this->disco()->download($this->rutaExistente($image), $image->original_name, $this->encabezados());
    }

    public function destroy(Quote $quote, Image $image, FotosDeCotizacion $fotos): RedirectResponse
    {
        Gate::authorize('managePhotos', $quote);

        $fotos->eliminar($image);

        return redirect()->route('quotes.show', $quote)->with('status', 'foto-eliminada');
    }

    private function disco(): Filesystem
    {
        return Storage::disk(FotosDeCotizacion::DISCO);
    }

    private function rutaExistente(Image $image): string
    {
        abort_unless($this->disco()->exists($image->path), 404);

        return $image->path;
    }

    /**
     * nosniff impide que el navegador "adivine" otro tipo de contenido distinto del declarado.
     *
     * @return array<string, string>
     */
    private function encabezados(): array
    {
        return ['X-Content-Type-Options' => 'nosniff'];
    }
}
