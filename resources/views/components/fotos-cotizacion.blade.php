{{-- Fotos de referencia de una cotización: miniaturas que pasan por la ruta protegida, con descarga y, si quien mira puede gestionarlas, quitar y agregar más. Requiere $quote->images cargado. --}}
@props(['quote', 'gestionar' => false])

@php
    $fotos = $quote->images;
    $libres = max(0, \App\Services\FotosDeCotizacion::MAX_FOTOS - $fotos->count());
@endphp

@if ($fotos->isNotEmpty() || ($gestionar && $libres > 0))
    <section class="rounded-lg bg-lienzo p-5 shadow-sm" aria-labelledby="titulo-fotos">
        <h2 id="titulo-fotos" class="font-semibold text-tinta">Fotos de referencia</h2>

        @if ($fotos->isEmpty())
            <p class="mt-2 text-sm text-suave">Todavía no hay fotos en esta cotización.</p>
        @else
            <ul class="mt-3 grid gap-4 sm:grid-cols-3">
                @foreach ($fotos as $foto)
                    <li class="space-y-2">
                        <a href="{{ route('quotes.photos.show', [$quote, $foto]) }}" target="_blank" rel="noopener">
                            <img src="{{ route('quotes.photos.show', [$quote, $foto]) }}" alt="Foto de referencia: {{ $foto->original_name }}" loading="lazy"
                                class="aspect-square w-full rounded-md border border-linea object-cover">
                        </a>
                        <p class="break-words text-xs text-suave">{{ $foto->original_name }}</p>
                        <div class="flex flex-wrap items-center gap-3 text-sm">
                            <a href="{{ route('quotes.photos.download', [$quote, $foto]) }}" class="text-enfasis underline">Descargar</a>
                            @if ($gestionar)
                                <form method="POST" action="{{ route('quotes.photos.destroy', [$quote, $foto]) }}" onsubmit="return confirm('¿Quitar esta foto de la cotización?')">
                                    @csrf
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" class="text-red-700 underline transition hover:text-red-900">Quitar</button>
                                </form>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($gestionar && $libres > 0)
            <form method="POST" action="{{ route('quotes.photos.store', $quote) }}" enctype="multipart/form-data" class="mt-4 space-y-3 border-t border-linea pt-4">
                @csrf
                <x-campo-fotos id="fotos-nuevas" :max="$libres" :obligatorio="true" etiqueta="Agregar fotos" />
                <button type="submit"
                    class="rounded-md border-2 border-enfasis px-4 py-2 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">Subir fotos</button>
            </form>
        @endif
    </section>
@endif
