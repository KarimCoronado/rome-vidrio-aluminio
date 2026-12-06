@php
    $categorias = config('catalogo.categorias');
    $formas = config('catalogo.formas');
    $tonos = config('catalogo.tonos_marco');
    $marcos = config('precios.marcos');
    $dinero = fn ($monto) => '$'.number_format((float) $monto, 2);
@endphp

<x-app-layout :title="'Cotización '.$quote->folio()">
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-tinta sm:text-3xl">Cotización {{ $quote->folio() }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-3 text-sm text-suave">
                    <span @class([
                        'rounded-full px-2.5 py-0.5 text-xs font-medium',
                        'bg-amber-100 text-amber-900' => $quote->status === 'pendiente',
                        'bg-emerald-100 text-emerald-900' => $quote->status !== 'pendiente',
                    ])>{{ \App\Models\Quote::ESTADOS[$quote->status] ?? $quote->status }}</span>
                    <span>Enviada el {{ $quote->created_at->format('d/m/Y') }}</span>
                </p>
            </div>

            <a href="{{ route('quotes.index') }}" class="text-sm text-suave underline transition hover:text-tinta">← Mis cotizaciones</a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
        @if (session('status') === 'cotizacion-enviada')
            <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900">
                <p class="font-semibold">Recibimos tu cotización.</p>
                <p class="mt-1">El taller la revisará y te responderá. Aquí mismo verás el precio confirmado cuando esté lista.</p>
            </div>
        @endif

        @if (session('status') === 'fotos-agregadas')
            <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900">Agregamos las fotos a tu cotización.</div>
        @elseif (session('status') === 'foto-eliminada')
            <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900">Quitamos la foto de tu cotización.</div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900">
                {{ $errors->first('photos') ?: $errors->first('photos.*') ?: 'Revisa los datos para poder continuar.' }}
            </div>
        @endif

        <ul class="space-y-3">
            @foreach ($quote->lines as $linea)
                <li class="rounded-lg bg-lienzo p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="font-semibold text-tinta">{{ $categorias[$linea->category]['nombre'] ?? $linea->category }}</h2>
                            @if ($linea->material_name)
                                <p class="text-sm text-cuerpo">{{ $linea->material_name }}</p>
                            @endif
                        </div>
                        <p class="text-sm text-suave">{{ $linea->quantity }} {{ (int) $linea->quantity === 1 ? 'pieza' : 'piezas' }}</p>
                    </div>

                    <dl class="mt-3 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                        @if ($linea->width_cm)
                            <div class="flex gap-2">
                                <dt class="text-suave">{{ $linea->material_id ? 'Medidas' : 'Medidas aproximadas' }}:</dt>
                                <dd class="text-cuerpo">
                                    @if ($linea->shape === 'circulo')
                                        diámetro {{ $linea->width_cm }} cm
                                    @elseif ($linea->shape === 'cuadrado')
                                        {{ $linea->width_cm }} × {{ $linea->width_cm }} cm
                                    @else
                                        {{ $linea->width_cm }} × {{ $linea->height_cm }} cm
                                    @endif
                                </dd>
                            </div>
                        @endif
                        @if ($linea->material_id)
                            <div class="flex gap-2">
                                <dt class="text-suave">Forma:</dt>
                                <dd class="text-cuerpo">{{ $formas[$linea->shape] ?? $linea->shape }}</dd>
                            </div>
                        @endif
                        @if ($linea->frame_line)
                            <div class="flex gap-2">
                                <dt class="text-suave">Marco:</dt>
                                <dd class="text-cuerpo">{{ $marcos[$linea->frame_line]['nombre'] ?? $linea->frame_line }}, {{ mb_strtolower($tonos[$linea->frame_tone] ?? (string) $linea->frame_tone) }}</dd>
                            </div>
                        @endif
                        @if ($linea->installed)
                            <div class="flex gap-2">
                                <dt class="text-suave">Instalación:</dt>
                                <dd class="text-cuerpo">Incluida</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($linea->notes)
                        <p class="mt-3 text-sm text-cuerpo">{{ $linea->notes }}</p>
                    @endif

                    <div class="mt-4 border-t border-linea pt-3 text-sm">
                        @if ($linea->tienePrecio())
                            <p class="flex flex-wrap justify-between gap-2">
                                <span class="text-suave">
                                    {{ $dinero($linea->precioUnitario()) }} por pieza
                                    {{ $linea->confirmed_price !== null ? '(confirmado por el taller)' : '(precio sugerido)' }}
                                </span>
                                <span class="font-semibold text-tinta">{{ $dinero($linea->subtotal) }}</span>
                            </p>
                        @else
                            <p class="text-suave">El taller te dará el precio de este producto.</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <section class="rounded-lg bg-lienzo p-5 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="font-semibold text-tinta">Total</h2>
                @if ($quote->total !== null)
                    <p class="text-xl font-semibold text-tinta">{{ $dinero($quote->total) }}</p>
                @else
                    <p class="text-sm text-suave">Por confirmar: falta el precio de algún producto.</p>
                @endif
            </div>
            <p class="mt-2 text-xs text-suave">{{ config('negocio.cotizacion.aviso_precios') }} Ninguna pieza cuesta menos de ${{ number_format((float) config('precios.precio_minimo'), 0) }}.</p>
        </section>

        <x-fotos-cotizacion :quote="$quote" :gestionar="auth()->user()->can('managePhotos', $quote)" />

        @if ($quote->response)
            <section class="rounded-lg border border-linea bg-lienzo p-5 shadow-sm">
                <h2 class="font-semibold text-tinta">Respuesta del taller</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-cuerpo">{{ $quote->response }}</p>
            </section>
        @endif

        @if ($quote->notes)
            <section class="rounded-lg bg-lienzo p-5 shadow-sm">
                <h2 class="font-semibold text-tinta">Tus notas</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-cuerpo">{{ $quote->notes }}</p>
            </section>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-4">
            <p class="text-sm text-suave">
                {{ config('negocio.cotizacion.aviso_whatsapp') }}
                <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener" class="text-enfasis underline">Abrir WhatsApp</a>
            </p>

            @can('delete', $quote)
                <form method="POST" action="{{ route('quotes.destroy', $quote) }}" onsubmit="return confirm('¿Eliminar esta cotización? Desaparecerá de tu lista y el taller la conservará como cancelada.')">
                    @csrf
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="text-sm text-red-700 underline transition hover:text-red-900">Eliminar cotización</button>
                </form>
            @endcan
        </div>
    </div>
</x-app-layout>
