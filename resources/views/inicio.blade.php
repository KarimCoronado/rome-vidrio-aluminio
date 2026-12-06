<x-public-layout title="Inicio">
    @php
        $fachada = config('galeria.fachada');
        $logoPortada = config('negocio.logos.portada');
        $proveedores = config('negocio.proveedores', []);
    @endphp

    <section class="relative isolate overflow-hidden bg-bloque">
        @if ($fachada)
            {{--
                La foto del local ocupa el fondo de la portada y se difumina hacia el texto (clase portada-foto en app.css):
                a la derecha en pantallas grandes y arriba en el celular. Es la imagen más grande de la página:
                se pide con prioridad para que la portada no tarde en verse.
            --}}
            <img src="{{ asset($fachada['archivo']) }}" alt="{{ $fachada['alt'] }}"
                width="{{ $fachada['ancho'] }}" height="{{ $fachada['alto'] }}" fetchpriority="high"
                class="portada-foto absolute inset-x-0 top-0 -z-10 h-64 w-full object-cover object-[50%_40%] dark:brightness-90 sm:h-80 lg:inset-y-0 lg:left-auto lg:right-0 lg:h-full lg:w-[58%] lg:object-[62%_45%]">
        @endif

        <div class="mx-auto max-w-7xl px-4 pb-16 pt-60 sm:px-6 sm:pb-24 sm:pt-[19rem] lg:px-8 lg:py-24">
            <div class="max-w-2xl lg:max-w-[48%]">
                @if ($logoPortada)
                    <img src="{{ asset($logoPortada['archivo']) }}" alt="{{ $logoPortada['alt'] }}"
                        width="{{ $logoPortada['ancho'] }}" height="{{ $logoPortada['alto'] }}"
                        class="mb-6 h-auto w-28 dark:invert sm:w-36">
                @endif
                <h1 class="text-3xl font-semibold text-tinta sm:text-5xl">{{ config('negocio.eslogan') }}</h1>
                <p class="mt-4 max-w-xl text-cuerpo">{{ config('negocio.descripcion_corta') }}</p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('tienda') }}" class="rounded-md bg-[var(--acento)] px-6 py-3 text-sm font-semibold text-[var(--marca-oscuro)] transition hover:brightness-95">Cotizar</a>
                    <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener" class="rounded-md border-2 border-enfasis px-6 py-2.5 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">Pedir asesoría por WhatsApp</a>
                </div>

                @if ($proveedores)
                    {{-- Los nombres se mencionan pero sin protagonismo: texto pequeño y gris. Se editan en config/negocio.php. --}}
                    <p class="mt-6 text-xs text-suave">
                        <span class="font-medium">Proveedores:</span>
                        {{ implode(' · ', $proveedores) }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    <section class="border-b border-linea-suave">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:grid-cols-3 sm:px-6 lg:px-8">
            <div>
                <p class="text-sm font-medium text-tinta">Todo bajo pedido</p>
                <p class="mt-1 text-sm text-suave">Cada pieza se fabrica a la medida de tu proyecto.</p>
            </div>
            <div>
                <p class="text-sm font-medium text-tinta">Medidas de 10 × 10 cm a 180 × 300 cm</p>
                <p class="mt-1 text-sm text-suave">Es el tamaño máximo de las hojas de cristal y espejo.</p>
            </div>
            <div>
                <p class="text-sm font-medium text-tinta">¿Dudas? Escríbenos</p>
                <p class="mt-1 text-sm text-suave">Te asesoramos por WhatsApp antes de cotizar.</p>
            </div>
        </div>
    </section>

    <section id="productos" class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
        <div class="sm:flex sm:items-end sm:justify-between">
            <h2 class="text-2xl font-semibold text-tinta">Lo que hacemos</h2>
            <a href="{{ route('tienda') }}" class="mt-2 inline-block text-sm text-enfasis underline sm:mt-0">Ver la tienda</a>
        </div>

        <ul class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-4 lg:grid-cols-7">
            @foreach ($categorias as $slug => $categoria)
                <li>
                    <a href="{{ route('tienda.categoria', $slug) }}" class="group block">
                        <div class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-bloque text-enfasis">
                            <x-categoria-media :slug="$slug" :nombre="$categoria['nombre']" icono-clase="size-14" />
                        </div>
                        <p class="mt-2 text-sm font-medium text-tinta">{{ $categoria['nombre'] }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 text-sm text-suave">Y otros trabajos a la medida.</p>
    </section>

    <section class="bg-[var(--marca-oscuro)] text-[var(--marca-suave)] dark:bg-marca-azul">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <p class="max-w-3xl text-2xl font-semibold sm:text-4xl">{{ config('negocio.destacado.titulo') }}</p>
            <p class="mt-4 max-w-2xl text-sm text-[var(--arena)]">{{ config('negocio.destacado.texto') }}</p>
        </div>
    </section>

    <section id="servicios" class="border-b border-linea-suave">
        <div class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-tinta">Servicios y soluciones a la medida</h2>
            <p class="mt-2 max-w-2xl text-sm text-suave">
                No nos limitamos a un catálogo de productos: desarrollamos propuestas de acuerdo con lo que cada cliente imagina y necesita.
            </p>

            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach (config('negocio.servicios') as $grupo => $servicios)
                    <div class="rounded-lg bg-bloque p-6">
                        <h3 class="font-semibold text-enfasis">{{ $grupo }}</h3>
                        <ul class="mt-3 space-y-1 text-sm text-cuerpo">
                            @foreach ($servicios as $servicio)
                                <li class="flex gap-2">
                                    <span aria-hidden="true" class="text-detalle">•</span>
                                    <span>{{ $servicio }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <section id="conocenos">
        <div class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-tinta">Conócenos</h2>

            <div class="mt-6 grid gap-8 md:grid-cols-2">
                <div>
                    <h3 class="text-sm font-medium text-tinta">Quiénes somos</h3>
                    @foreach (config('negocio.descripcion') as $parrafo)
                        <p class="mt-2 text-sm text-suave">{{ $parrafo }}</p>
                    @endforeach
                </div>

                <div>
                    <h3 class="text-sm font-medium text-tinta">Para quién trabajamos</h3>
                    <p class="mt-2 text-sm text-suave">{{ config('negocio.publico') }}</p>

                    <ul class="mt-4 space-y-2 text-sm text-cuerpo">
                        @foreach (config('negocio.frases') as $frase)
                            <li class="flex gap-2">
                                <span aria-hidden="true" class="text-detalle">✓</span>
                                <span>{{ $frase }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section id="materiales" class="border-t border-linea-suave">
        <div class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-tinta">Materiales</h2>
            <p class="mt-4 max-w-2xl text-sm text-suave">
                Trabajamos con cristal (claro, luna, esmerilado, reflecta, filtrasol, bronce y templado),
                aluminio, policarbonato y acrílico.
            </p>
        </div>
    </section>

    <section id="contacto" class="border-t border-linea-suave">
        <div class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-tinta">Visítanos</h2>
            <p class="mt-2 max-w-2xl text-sm text-suave">{{ config('negocio.frase_contacto') }}</p>

            <p class="mt-4 text-sm text-suave">{{ config('negocio.direccion') }}</p>
            @if (config('negocio.horario'))
                <p class="mt-1 text-sm text-suave">{{ config('negocio.horario') }}</p>
            @endif

            <iframe title="Ubicación de {{ config('negocio.nombre') }}" src="{{ config('negocio.maps_embed_url') }}"
                class="mt-6 h-72 w-full rounded-lg border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </section>
</x-public-layout>