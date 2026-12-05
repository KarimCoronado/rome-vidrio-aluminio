<x-public-layout title="Inicio">
    <section class="bg-[var(--marca-suave)]">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-24 lg:px-8">
            <h1 class="max-w-2xl text-3xl font-semibold text-gray-900 sm:text-5xl">{{ config('negocio.eslogan') }}</h1>
            <p class="mt-4 max-w-xl text-gray-600">Todo se fabrica bajo pedido, a la medida de cada cliente.</p>

            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('tienda') }}" class="rounded-md bg-[var(--marca)] px-6 py-3 text-sm font-medium text-white transition hover:bg-[var(--marca-oscuro)]">Cotizar</a>
                <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener" class="rounded-md border border-gray-300 bg-white px-6 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Pedir asesoría por WhatsApp</a>
            </div>
        </div>
    </section>

    <section id="conocenos" class="mx-auto max-w-7xl scroll-mt-8 px-4 py-12 sm:px-6 lg:px-8">
        <h2 class="text-2xl font-semibold text-gray-900">Conócenos</h2>

        <div class="mt-6 grid gap-8 md:grid-cols-3">
            <div>
                <h3 class="text-sm font-medium text-gray-900">Quiénes somos</h3>
                <p class="mt-2 text-sm text-gray-600">Somos un taller de vidrio y aluminio. Todo lo que hacemos es bajo pedido.</p>
                <p class="mt-2 text-sm italic text-gray-400">Pendiente: historia del negocio.</p>
            </div>

            <div>
                <h3 class="text-sm font-medium text-gray-900">Qué hacemos</h3>
                <ul class="mt-2 space-y-1 text-sm text-gray-600">
                    @foreach ($categorias as $categoria)
                        <li>{{ $categoria['nombre'] }}</li>
                    @endforeach
                    <li>Y otros trabajos a la medida</li>
                </ul>
            </div>

            <div>
                <h3 class="text-sm font-medium text-gray-900">Para quién trabajamos</h3>
                <p class="mt-2 text-sm italic text-gray-400">Pendiente: público al que atiende el taller.</p>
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
            <p class="mt-4 text-sm text-gray-600">{{ config('negocio.direccion') }}</p>
            <p class="mt-1 text-sm text-gray-600">{{ config('negocio.horario') }}</p>

            <iframe title="Ubicación de {{ config('negocio.nombre') }}" src="{{ config('negocio.maps_embed_url') }}"
                class="mt-6 h-72 w-full rounded-lg border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
        </div>
    </section>
</x-public-layout>
