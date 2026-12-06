<x-app-layout title="Mis cotizaciones">
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-tinta sm:text-3xl">Mis cotizaciones</h1>
                <p class="mt-1 text-sm text-suave">Lo que has pedido al taller y lo que ya respondió.</p>
            </div>
            <a href="{{ route('quotes.create') }}"
                class="rounded-md bg-boton px-5 py-2.5 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">Nueva cotización</a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6">
        @if (session('status') === 'cotizacion-eliminada')
            <div role="status" class="mb-6 rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900">
                La cotización se eliminó.
            </div>
        @endif

        @if ($quotes->isEmpty())
            <section class="rounded-lg bg-lienzo p-8 text-center shadow-sm">
                <h2 class="font-semibold text-tinta">Todavía no has pedido ninguna cotización</h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-suave">Elige tus productos, captura las medidas y mira el precio sugerido al momento.</p>
                <a href="{{ route('quotes.create') }}"
                    class="mt-5 inline-block rounded-md bg-boton px-6 py-3 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">Pedir mi primera cotización</a>
            </section>
        @else
            <ul class="space-y-3">
                @foreach ($quotes as $quote)
                    <li class="rounded-lg bg-lienzo p-5 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-3">
                            <div>
                                <a href="{{ route('quotes.show', $quote) }}" class="font-semibold text-tinta underline-offset-4 hover:underline">{{ $quote->folio() }}</a>
                                <p class="mt-0.5 text-sm text-suave">
                                    {{ $quote->created_at->format('d/m/Y') }} · {{ $quote->lines_count }} {{ (int) $quote->lines_count === 1 ? 'producto' : 'productos' }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-6 gap-y-2">
                                <span @class([
                                    'rounded-full px-2.5 py-0.5 text-xs font-medium',
                                    'bg-amber-100 text-amber-900' => $quote->status === 'pendiente',
                                    'bg-emerald-100 text-emerald-900' => $quote->status !== 'pendiente',
                                ])>{{ \App\Models\Quote::ESTADOS[$quote->status] ?? $quote->status }}</span>

                                <p class="text-sm font-semibold text-tinta">
                                    @if ($quote->total !== null)
                                        ${{ number_format((float) $quote->total, 2) }}
                                    @else
                                        <span class="font-normal text-suave">Por confirmar</span>
                                    @endif
                                </p>

                                <a href="{{ route('quotes.show', $quote) }}"
                                    class="rounded-md border-2 border-enfasis px-4 py-1.5 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">Ver</a>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="mt-6">{{ $quotes->links() }}</div>
        @endif
    </div>
</x-app-layout>
