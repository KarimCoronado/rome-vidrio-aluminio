<x-public-layout title="Tienda">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <nav aria-label="Migas de pan">
            <ol class="flex items-center gap-1 text-xs text-gray-500">
                <li><a href="{{ route('inicio') }}" class="hover:text-gray-800">Inicio</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-gray-800">Tienda</li>
            </ol>
        </nav>

        <div class="mt-4 sm:flex sm:items-end sm:justify-between">
            <div class="max-w-lg">
                <h1 class="text-2xl font-semibold text-gray-900 sm:text-3xl">Tienda</h1>
                <p class="mt-2 text-sm text-gray-600">Elige una categoría para cotizar. Todo se fabrica bajo pedido.</p>
            </div>

            <p class="mt-4 text-sm text-gray-500 sm:mt-0">{{ count($categorias) }} categorías</p>
        </div>

        <div class="mt-6">
            <x-aviso-cotizacion />
        </div>

        <ul class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3">
            @foreach ($categorias as $slug => $categoria)
                <li>
                    <article class="group relative">
                        {{-- Cuando el taller entregue la foto, se reemplaza el icono por una <img> con la misma proporción. --}}
                        <div class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-[var(--marca-suave)] text-[var(--marca)]">
                                                <article class="group relative">
                        <div class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-[var(--marca-suave)] text-[var(--marca)]">
                            <x-categoria-media :slug="$slug" :nombre="$categoria['nombre']" />
                        </div>

                        <h2 class="mt-3 text-sm font-medium text-gray-900">{{ $categoria['nombre'] }}</h2>
                        <p class="mt-1 text-xs text-gray-600">{{ $categoria['descripcion'] ?? 'Hecho a tu medida' }}</p>
                        <p class="mt-1 text-xs text-gray-400">Cotización disponible pronto</p>
                    </article>
                        </div>

                        <h2 class="mt-3 text-sm font-medium text-gray-900">{{ $categoria['nombre'] }}</h2>
                        <p class="mt-1 text-xs text-gray-600">Hecho a tu medida</p>
                        <p class="mt-1 text-xs text-gray-400">Cotización disponible pronto</p>
                    </article>
                </li>
            @endforeach
        </ul>
    </div>
</x-public-layout>
