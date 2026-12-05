<x-public-layout title="Inicio">
    <section class="bg-[var(--marca-suave)]">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <h1 class="max-w-2xl text-3xl font-semibold text-[var(--marca-oscuro)] sm:text-5xl">{{ config('negocio.eslogan') }}</h1>
            <p class="mt-4 max-w-xl text-gray-700">{{ config('negocio.descripcion_corta') }}</p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('tienda') }}" class="rounded-md bg-[var(--acento)] px-6 py-3 text-sm font-semibold text-[var(--marca-oscuro)] transition hover:brightness-95">Cotizar</a>
                <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener" class="rounded-md border border-gray-400 bg-white px-6 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Pedir asesoría por WhatsApp</a>
            </div>
        </div>
    </section>

    <section class="border-b border-gray-100">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:grid-cols-3 sm:px-6 lg:px-8">
            <div>
                <p class="text-sm font-medium text-gray-900">Todo bajo pedido</p>
                <p class="mt-1 text-sm text-gray-600">Cada pieza se fabrica a la medida de tu proyecto.</p>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-900">Medidas de 10 × 10 cm a 180 × 300 cm</p>
                <p class="mt-1 text-sm text-gray-600">Es el tamaño máximo de las hojas de cristal y espejo.</p>
            </div>
            <div>
                <p class="text-sm font-medium text-gray-900">¿Dudas? Escríbenos</p>
                <p class="mt-1 text-sm text-gray-600">Te asesoramos por WhatsApp antes de cotizar.</p>
            </div>
        </div>
    </section>

    <section id="productos" class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
        <div class="sm:flex sm:items-end sm:justify-between">
            <h2 class="text-2xl font-semibold text-gray-900">Lo que hacemos</h2>
            <a href="{{ route('tienda') }}" class="mt-2 inline-block text-sm text-[var(--marca)] underline sm:mt-0">Ver la tienda</a>
        </div>

        <ul class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($categorias as $slug => $categoria)
                <li>
                    <a href="{{ route('tienda.categoria', $slug) }}" class="group block">
                        <div class="flex aspect-square w-full items-center justify-center rounded-lg bg-[var(--marca-suave)] text-[var(--marca)]">
                                                        <x-categoria-media :slug="$slug" :nombre="$categoria['nombre']" icono-clase="size-14" />
                        </div>
                        <p class="mt-2 text-sm font-medium text-gray-900">{{ $categoria['nombre'] }}</p>
                    </a>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 text-sm text-gray-600">Y otros trabajos a la medida.</p>
    </section>

    <section class="bg-[var(--marca-oscuro)] text-[var(--marca-suave)]">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
            <p class="max-w-3xl text-2xl font-semibold sm:text-4xl">{{ config('negocio.destacado.titulo') }}</p>
            <p class="mt-4 max-w-2xl text-sm text-[var(--arena)]">{{ config('negocio.destacado.texto') }}</p>
        </div>
    </section>

    <section id="servicios" class="border-b border-gray-100">
        <div class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-gray-900">Servicios y soluciones a la medida</h2>
            <p class="mt-2 max-w-2xl text-sm text-gray-600">
                No nos limitamos a un catálogo de productos: desarrollamos propuestas de acuerdo con lo que cada cliente imagina y necesita.
            </p>

            <div class="mt-8 grid gap-6 md:grid-cols-3">
                @foreach (config('negocio.servicios') as $grupo => $servicios)
                    <div class="rounded-lg bg-[var(--marca-suave)] p-6">
                        <h3 class="font-semibold text-[var(--marca)]">{{ $grupo }}</h3>
                        <ul class="mt-3 space-y-1 text-sm text-gray-700">
                            @foreach ($servicios as $servicio)
                                <li class="flex gap-2">
                                    <span aria-hidden="true" class="text-[var(--terracota)]">•</span>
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
            <h2 class="text-2xl font-semibold text-gray-900">Conócenos</h2>

            <div class="mt-6 grid gap-8 md:grid-cols-2">
                <div>
                    <h3 class="text-sm font-medium text-gray-900">Quiénes somos</h3>
                    @foreach (config('negocio.descripcion') as $parrafo)
                        <p class="mt-2 text-sm text-gray-600">{{ $parrafo }}</p>
                    @endforeach
                </div>

                <div>
                    <h3 class="text-sm font-medium text-gray-900">Para quién trabajamos</h3>
                    <p class="mt-2 text-sm text-gray-600">{{ config('negocio.publico') }}</p>

                    <ul class="mt-4 space-y-2 text-sm text-gray-700">
                        @foreach (config('negocio.frases') as $frase)
                            <li class="flex gap-2">
                                <span aria-hidden="true" class="text-[var(--terracota)]">✓</span>
                                <span>{{ $frase }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section id="materiales" class="border-t border-gray-100">
        <div class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-gray-900">Materiales</h2>
            <p class="mt-4 max-w-2xl text-sm text-gray-600">
                Trabajamos con cristal (claro, luna, esmerilado, reflecta, filtrasol, bronce y templado),
                aluminio, policarbonato y acrílico.
            </p>
        </div>
    </section>

    <section id="contacto" class="border-t border-gray-100">
        <div class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
            <h2 class="text-2xl font-semibold text-gray-900">Visítanos</h2>
            <p class="mt-2 max-w-2xl text-sm text-gray-600">{{ config('negocio.frase_contacto') }}</p>

            <p class="mt-4 text-sm text-gray-600">{{ config('negocio.direccion') }}</p>
            @if (config('negocio.horario'))
                <p class="mt-1 text-sm text-gray-600">{{ config('negocio.horario') }}</p>
            @endif

            <iframe title="Ubicación de {{ config('negocio.nombre') }}" src="{{ config('negocio.maps_embed_url') }}"
                class="mt-6 h-72 w-full rounded-lg border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </section>
</x-public-layout>