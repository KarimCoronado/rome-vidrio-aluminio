<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuoteRequest;
use App\Models\Quote;
use App\Services\AvisosDeCotizacion;
use App\Services\Catalogo;
use App\Services\CotizacionService;
use App\Services\FotosDeCotizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Cotizaciones del cliente: pedirlas, verlas y borrar las que el taller todavía no responde.
 * Un cliente solo ve y borra las suyas (QuotePolicy). El administrador atiende las de todos
 * desde su propio panel, no desde aquí.
 */
class QuoteController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Quote::class);

        return view('quotes.index', [
            // withCount trae cuántos productos tiene cada cotización en la misma consulta del listado.
            'quotes' => $request->user()->quotes()->withCount('lines')->latest()->latest('id')->paginate(10),
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Quote::class);

        // Si la validación falló, el formulario vuelve con lo que se había capturado.
        $lineas = $request->old('lines');

        if (! is_array($lineas) || $lineas === []) {
            $categoria = $request->query('categoria');
            $categoria = is_string($categoria) && Catalogo::categoria($categoria) !== null ? $categoria : '';

            $lineas = [['category' => $categoria]];
        }

        return view('quotes.create', [
            'catalogo' => Catalogo::paraFormulario(),
            'lineas' => $lineas,
            'notas' => $request->old('notes'),
            'maxLineas' => StoreQuoteRequest::MAX_LINEAS,
        ]);
    }

    public function store(StoreQuoteRequest $request, CotizacionService $cotizaciones, FotosDeCotizacion $fotos, AvisosDeCotizacion $avisos): RedirectResponse
    {
        // La cotización y sus fotos se guardan juntas: si algo falla con las fotos, no queda una cotización a medias.
        $quote = $request->user()->getConnection()->transaction(function () use ($request, $cotizaciones, $fotos) {
            $quote = $cotizaciones->crear($request->user(), $request->validated());
            $fotos->guardar($quote, $request->file('photos', []));

            return $quote;
        });

        // Correo de confirmación para el cliente y aviso para el taller (en cola; si fallan, la cotización ya está guardada).
        $avisos->recibida($quote);

        return redirect()->route('quotes.show', $quote)->with('status', 'cotizacion-enviada');
    }

    public function show(Quote $quote): View
    {
        Gate::authorize('view', $quote);

        return view('quotes.show', [
            'quote' => $quote->loadMissing('lines', 'images'),
        ]);
    }

    public function destroy(Quote $quote): RedirectResponse
    {
        Gate::authorize('delete', $quote);

        // Para el cliente la cotización se elimina; el taller la conserva como "cancelada".
        $quote->cancelar();

        return redirect()->route('quotes.index')->with('status', 'cotizacion-eliminada');
    }
}
