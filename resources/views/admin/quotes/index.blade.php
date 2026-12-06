@php
    $filtros = [
        ['clave' => null, 'texto' => 'Todas', 'cantidad' => array_sum($conteos)],
        ['clave' => 'pendiente', 'texto' => 'Pendientes', 'cantidad' => $conteos['pendiente'] ?? 0],
        ['clave' => 'respondida', 'texto' => 'Respondidas', 'cantidad' => $conteos['respondida'] ?? 0],
        ['clave' => 'cancelada', 'texto' => 'Canceladas', 'cantidad' => $conteos['cancelada'] ?? 0],
    ];
@endphp

<x-app-layout title="Cotizaciones de clientes">
    <x-slot name="header">
        <h1 class="text-2xl font-semibold text-tinta sm:text-3xl">Cotizaciones de clientes</h1>
        <p class="mt-1 text-sm text-suave">El registro de lo que ha pedido cada cliente. Entra a una cotización para confirmar precios y responder.</p>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <nav aria-label="Filtrar por estado">
                <ul class="flex flex-wrap gap-2">
                    @foreach ($filtros as $filtro)
                        <li>
                            <a href="{{ route('admin.quotes.index', array_filter(['estado' => $filtro['clave'], 'buscar' => $buscar])) }}"
                                @class([
                                    'inline-flex items-center gap-2 rounded-full border px-4 py-1.5 text-sm transition',
                                    'border-tinta bg-tinta font-semibold text-lienzo' => $estado === $filtro['clave'],
                                    'border-linea-fuerte bg-lienzo text-cuerpo hover:border-tinta' => $estado !== $filtro['clave'],
                                ])>
                                {{ $filtro['texto'] }}
                                <span class="text-xs opacity-80">{{ $filtro['cantidad'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <form method="GET" action="{{ route('admin.quotes.index') }}" role="search" class="flex flex-wrap items-center gap-2">
                @if ($estado)
                    <input type="hidden" name="estado" value="{{ $estado }}">
                @endif
                <label for="buscar" class="sr-only">Buscar por cliente, correo o folio</label>
                <input id="buscar" name="buscar" type="search" value="{{ $buscar }}" maxlength="100" placeholder="Cliente, correo o folio"
                    class="w-56 rounded-md border border-linea-fuerte bg-lienzo px-3 py-2 text-sm text-tinta shadow-sm focus:border-enfasis focus:outline-none focus:ring-1 focus:ring-enfasis">
                <button type="submit" class="rounded-md bg-boton px-4 py-2 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">Buscar</button>
                @if ($buscar !== '')
                    <a href="{{ route('admin.quotes.index', array_filter(['estado' => $estado])) }}" class="text-sm text-suave underline transition hover:text-tinta">Limpiar</a>
                @endif
            </form>
        </div>

        <div class="mt-6">
            @if ($quotes->isEmpty())
                <section class="rounded-lg bg-lienzo p-8 text-center shadow-sm">
                    <h2 class="font-semibold text-tinta">
                        @if ($buscar !== '' || $estado)
                            Ninguna cotización coincide con ese filtro
                        @else
                            Todavía no hay cotizaciones
                        @endif
                    </h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-suave">Cuando un cliente pida una cotización aparecerá aquí.</p>
                </section>
            @else
                <ul class="space-y-3">
                    @foreach ($quotes as $quote)
                        <li class="rounded-lg bg-lienzo p-5 shadow-sm">
                            <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
                                <div class="min-w-0">
                                    <a href="{{ route('admin.quotes.show', $quote) }}" class="font-semibold text-tinta underline-offset-4 hover:underline">{{ $quote->folio() }}</a>
                                    <p class="mt-0.5 break-words text-sm text-cuerpo">{{ $quote->user->name }} · {{ $quote->user->email }}</p>
                                    <p class="mt-0.5 text-sm text-suave">
                                        {{ $quote->created_at->format('d/m/Y H:i') }} · {{ $quote->lines_count }} {{ (int) $quote->lines_count === 1 ? 'producto' : 'productos' }}
                                    </p>
                                    @if ($quote->trashed())
                                        <p class="mt-0.5 text-sm text-suave">El cliente la canceló el {{ $quote->deleted_at->format('d/m/Y H:i') }}.</p>
                                    @endif
                                </div>

                                <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                                    <x-estado-cotizacion :estado="$quote->status" />

                                    <p class="text-sm font-semibold text-tinta">
                                        @if ($quote->total !== null)
                                            ${{ number_format((float) $quote->total, 2) }}
                                        @else
                                            <span class="font-normal text-suave">Por confirmar</span>
                                        @endif
                                    </p>

                                    <a href="{{ route('admin.quotes.show', $quote) }}"
                                        class="rounded-md border-2 border-enfasis px-4 py-1.5 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">{{ $quote->trashed() ? 'Ver' : 'Revisar' }}</a>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                <div class="mt-6">{{ $quotes->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>
