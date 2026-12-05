<x-public-layout title="Tienda">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <h1 class="text-2xl font-semibold text-gray-900 sm:text-3xl">Tienda</h1>
        <p class="mt-2 max-w-lg text-sm text-gray-600">Elige una categoría para cotizar. Todo se fabrica bajo pedido.</p>

        <div class="mt-6">
            <x-aviso-cotizacion />
        </div>

        <ul class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3">
            @foreach ($categorias as $categoria)
                <li>
                    {{-- La foto de cada categoría reemplaza este bloque cuando el taller la entregue. --}}
                    <div class="flex aspect-square w-full items-center justify-center rounded-lg bg-[var(--marca-suave)] p-4 text-center text-sm font-medium text-[var(--marca)]">
                        {{ $categoria['nombre'] }}
                    </div>
                    <h2 class="mt-3 text-sm font-medium text-gray-900">{{ $categoria['nombre'] }}</h2>
                    <p class="mt-1 text-xs text-gray-600">Cotización disponible pronto</p>
                </li>
            @endforeach
        </ul>
    </div>
</x-public-layout>
