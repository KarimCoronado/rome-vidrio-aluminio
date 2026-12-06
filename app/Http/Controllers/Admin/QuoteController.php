<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateQuoteRequest;
use App\Models\Quote;
use App\Services\AvisosDeCotizacion;
use App\Services\RevisionCotizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Cotizaciones de todos los clientes, para el taller. Las rutas ya exigen ser administrador
 * (can:manage-catalog); aquí además se consulta la QuotePolicy en cada acción sobre una cotización.
 * El taller no borra cotizaciones: son el registro de lo que ha pedido cada cliente. Las que el cliente
 * borró (canceladas, borrado lógico) también aparecen aquí, solo para consulta.
 */
class QuoteController extends Controller
{
    public function index(Request $request): View
    {
        $estado = $request->query('estado');
        $estado = is_string($estado) && isset(Quote::ESTADOS[$estado]) ? $estado : null;
        $buscar = trim((string) $request->query('buscar', ''));

        $quotes = Quote::withTrashed()
            ->with('user:id,name,email')
            ->withCount('lines')
            ->when($estado, fn ($consulta) => $consulta->where('status', $estado))
            ->when($buscar !== '', function ($consulta) use ($buscar) {
                $consulta->where(function ($consulta) use ($buscar) {
                    $consulta->whereHas('user', fn ($cliente) => $cliente
                        ->where('name', 'like', "%{$buscar}%")
                        ->orWhere('email', 'like', "%{$buscar}%"));

                    // También se puede buscar por folio: "COT-0012", "cot12" o solo "12".
                    if (preg_match('/^(?:cot-?)?0*(\d+)$/i', $buscar, $folio)) {
                        $consulta->orWhere('id', (int) $folio[1]);
                    }
                });
            })
            ->latest()
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $conteos = [];
        foreach (array_keys(Quote::ESTADOS) as $clave) {
            $conteos[$clave] = Quote::withTrashed()->where('status', $clave)->count();
        }

        return view('admin.quotes.index', [
            'quotes' => $quotes,
            'estado' => $estado,
            'buscar' => $buscar,
            'conteos' => $conteos,
        ]);
    }

    public function show(Quote $quote): View
    {
        Gate::authorize('view', $quote);

        $quote->load(['user', 'lines', 'images']);

        // Si la revisión falló, el formulario vuelve con lo que se escribió; si no, con lo guardado.
        $precios = [];
        foreach ($quote->lines as $linea) {
            $precios[$linea->id] = old("lines.{$linea->id}.confirmed_price", $linea->confirmed_price);
        }

        return view('admin.quotes.show', [
            'quote' => $quote,
            'precios' => $precios,
            'estado' => old('status', $quote->status),
            'cancelada' => $quote->trashed(),
            'respuesta' => old('response', $quote->response),
            'anteriores' => Quote::withTrashed()->where('user_id', $quote->user_id)
                ->whereKeyNot($quote->id)
                ->withCount('lines')
                ->latest()
                ->latest('id')
                ->limit(5)
                ->get(),
        ]);
    }

    public function update(UpdateQuoteRequest $request, Quote $quote, RevisionCotizacion $revision, AvisosDeCotizacion $avisos): RedirectResponse
    {
        $estabaRespondida = $quote->status === 'respondida';

        $revision->aplicar($quote, $request->validated());

        // Se avisa al cliente solo la vez que la cotización pasa a "respondida", no en cada cambio que se guarde después.
        if (! $estabaRespondida && $quote->status === 'respondida') {
            $avisos->respondida($quote);
        }

        return redirect()
            ->route('admin.quotes.show', $quote)
            ->with('status', 'cotizacion-actualizada');
    }
}
