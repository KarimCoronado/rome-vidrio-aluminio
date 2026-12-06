@php
    $categorias = config('catalogo.categorias');
    $formas = config('catalogo.formas');
    $tonos = config('catalogo.tonos_marco');
    $marcos = config('precios.marcos');
    $minimo = (float) config('precios.precio_minimo');
    // Las que el cliente canceló solo se consultan: el formulario se ve, pero apagado y sin botón de guardar.
    $opcionesDeEstado = $cancelada ? \App\Models\Quote::ESTADOS : \App\Models\Quote::ESTADOS_DE_REVISION;
    $dinero = fn ($monto) => '$'.number_format((float) $monto, 2);
    $entrada = 'mt-1 block w-full rounded-md border border-linea-fuerte bg-lienzo px-3 py-2 text-sm text-tinta shadow-sm focus:border-enfasis focus:outline-none focus:ring-1 focus:ring-enfasis disabled:cursor-not-allowed disabled:bg-bloque disabled:text-suave';
@endphp

<x-app-layout :title="'Cotización '.$quote->folio()">
    <x-slot name="header">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-semibold text-tinta sm:text-3xl">Cotización {{ $quote->folio() }}</h1>
                <p class="mt-1 flex flex-wrap items-center gap-3 text-sm text-suave">
                    <x-estado-cotizacion :estado="$quote->status" />
                    <span>Enviada el {{ $quote->created_at->format('d/m/Y H:i') }}</span>
                    @if ($cancelada)
                        <span>Cancelada el {{ $quote->deleted_at->format('d/m/Y H:i') }}</span>
                    @endif
                </p>
            </div>

            <a href="{{ route('admin.quotes.index') }}" class="text-sm text-suave underline transition hover:text-tinta">← Cotizaciones de clientes</a>
        </div>
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-6 px-4 py-8 sm:px-6">
        @if (session('status') === 'cotizacion-actualizada')
            <div role="status" class="rounded-lg border border-emerald-300 bg-emerald-50 p-4 text-sm text-emerald-900">
                Guardamos los cambios de la cotización.
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900">
                Revisa los campos marcados en rojo para poder guardar.
            </div>
        @endif

        @if ($cancelada)
            <div role="status" class="rounded-lg border border-gray-300 bg-gray-100 p-4 text-sm text-gray-900">
                <p class="font-semibold">El cliente canceló esta cotización.</p>
                <p class="mt-1">Se conserva como registro de lo que pidió. Ya no se puede revisar ni responder.</p>
            </div>
        @endif

        <section class="rounded-lg bg-lienzo p-5 shadow-sm">
            <h2 class="font-semibold text-tinta">Cliente</h2>
            <dl class="mt-2 grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                <div class="flex gap-2">
                    <dt class="text-suave">Nombre:</dt>
                    <dd class="break-words text-cuerpo">{{ $quote->user->name }}</dd>
                </div>
                <div class="flex gap-2">
                    <dt class="text-suave">Correo:</dt>
                    <dd class="break-all"><a href="mailto:{{ $quote->user->email }}" class="text-enfasis underline">{{ $quote->user->email }}</a></dd>
                </div>
                <div class="flex gap-2">
                    <dt class="text-suave">Cliente desde:</dt>
                    <dd class="text-cuerpo">{{ $quote->user->created_at->format('d/m/Y') }}</dd>
                </div>
            </dl>

            @if ($quote->notes)
                <h3 class="mt-4 text-sm font-semibold text-tinta">Notas del cliente</h3>
                <p class="mt-1 whitespace-pre-line text-sm text-cuerpo">{{ $quote->notes }}</p>
            @endif
        </section>

        <x-fotos-cotizacion :quote="$quote" />

        <form method="POST" action="{{ route('admin.quotes.update', $quote) }}" class="space-y-6">
            @csrf
            <input type="hidden" name="_method" value="PUT">

            <fieldset class="m-0 min-w-0 space-y-6 border-0 p-0" {{ $cancelada ? 'disabled' : '' }}>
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
                                    <dt class="text-suave">{{ $linea->material_name ? 'Medidas' : 'Medidas aproximadas' }}:</dt>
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
                            @if ($linea->material_name)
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

                        <div class="mt-4 border-t border-linea pt-3">
                            <label for="precio-{{ $linea->id }}" class="block text-sm font-medium text-tinta">Precio por pieza (sin IVA)</label>
                            <div class="relative mt-1 max-w-xs">
                                <span aria-hidden="true" class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-sm text-suave">$</span>
                                <input id="precio-{{ $linea->id }}" name="lines[{{ $linea->id }}][confirmed_price]" type="number" inputmode="decimal" step="0.01"
                                    min="{{ $minimo }}" max="999999.99" value="{{ $precios[$linea->id] }}" placeholder="Sin precio"
                                    class="block w-full rounded-md border border-linea-fuerte bg-lienzo py-2 pe-3 ps-7 text-sm text-tinta shadow-sm focus:border-enfasis focus:outline-none focus:ring-1 focus:ring-enfasis disabled:cursor-not-allowed disabled:bg-bloque disabled:text-suave">
                            </div>
                            <p class="mt-1 text-sm text-red-700">{{ $errors->first('lines.'.$linea->id.'.confirmed_price') }}</p>

                            <p class="mt-1 text-xs text-suave">
                                @if ($linea->auto_price !== null)
                                    Precio sugerido por el sistema: {{ $dinero($linea->auto_price) }} por pieza.
                                    @if ($linea->confirmed_price === null && ! $cancelada)
                                        Si lo dejas vacío, el cliente ve este precio como sugerido.
                                    @endif
                                @else
                                    Este producto no tiene precio automático: el cliente verá «El taller te dará el precio» hasta que lo captures.
                                @endif
                                El precio mínimo por pieza es {{ $dinero($minimo) }}.
                            </p>

                            @if ($linea->subtotal !== null)
                                <p class="mt-2 text-sm text-cuerpo">Subtotal guardado ({{ $linea->quantity }} {{ (int) $linea->quantity === 1 ? 'pieza' : 'piezas' }}): <span class="font-semibold text-tinta">{{ $dinero($linea->subtotal) }}</span></p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>

            <section class="rounded-lg bg-lienzo p-5 shadow-sm">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="font-semibold text-tinta">Total guardado</h2>
                    @if ($quote->total !== null)
                        <p class="text-xl font-semibold text-tinta">{{ $dinero($quote->total) }}</p>
                    @else
                        <p class="text-sm text-suave">Por confirmar: falta el precio de algún producto.</p>
                    @endif
                </div>
                <p class="mt-2 text-xs text-suave">El total se recalcula al guardar con los precios de arriba. No incluye IVA.</p>
            </section>

            <section class="rounded-lg border border-linea bg-lienzo p-5 shadow-sm">
                <h2 class="font-semibold text-tinta">Respuesta del taller</h2>

                <label for="response" class="mt-3 block text-sm font-medium text-tinta">Mensaje para el cliente</label>
                <textarea id="response" name="response" rows="5" maxlength="2000" class="{{ $entrada }}">{{ $respuesta }}</textarea>
                <p class="mt-1 text-sm text-red-700">{{ $errors->first('response') }}</p>

                <label for="status" class="mt-4 block text-sm font-medium text-tinta">Estado</label>
                <select id="status" name="status" class="{{ $entrada }} sm:max-w-xs">
                    @foreach ($opcionesDeEstado as $clave => $nombre)
                        <option value="{{ $clave }}" {{ $estado === $clave ? 'selected' : '' }}>{{ $nombre }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-sm text-red-700">{{ $errors->first('status') }}</p>
                @if (! $cancelada)
                    <p class="mt-1 text-xs text-suave">Al marcarla como «Respondida» el cliente ve tu mensaje y los precios confirmados en su cuenta.</p>
                @endif

                <div class="mt-5 flex flex-wrap items-center gap-4">
                    @if (! $cancelada)
                        <button type="submit" class="rounded-md bg-boton px-6 py-3 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">Guardar cambios</button>
                    @endif
                    <a href="{{ route('admin.quotes.index') }}" class="text-sm text-suave underline transition hover:text-tinta">Volver al listado</a>
                </div>
            </section>
            </fieldset>
        </form>

        @if ($anteriores->isNotEmpty())
            <section class="rounded-lg bg-lienzo p-5 shadow-sm">
                <h2 class="font-semibold text-tinta">Otras cotizaciones de este cliente</h2>
                <ul class="mt-3 divide-y divide-linea text-sm">
                    @foreach ($anteriores as $otra)
                        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2">
                            <a href="{{ route('admin.quotes.show', $otra) }}" class="font-medium text-enfasis underline">{{ $otra->folio() }}</a>
                            <span class="text-suave">{{ $otra->created_at->format('d/m/Y') }} · {{ $otra->lines_count }} {{ (int) $otra->lines_count === 1 ? 'producto' : 'productos' }}</span>
                            <x-estado-cotizacion :estado="$otra->status" />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-app-layout>
