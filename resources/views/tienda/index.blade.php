{{--
    Listado de la tienda. Estructura adaptada de la plantilla Storefront de HyperUI (licencia MIT, https://hyperui.dev).
    Variables: $categorias (colección slug => datos) y $filtro (null, 'automatico' o 'manual').
--}}
@php
    $filtros = [
        ['texto' => 'Todas', 'url' => route('tienda'), 'activo' => $filtro === null],
        ['texto' => 'Con precio automático', 'url' => route('tienda', ['precio' => 'automatico']), 'activo' => $filtro === 'automatico'],
        ['texto' => 'Con asesor', 'url' => route('tienda', ['precio' => 'manual']), 'activo' => $filtro === 'manual'],
    ];

    $total = $categorias->count();
@endphp

<x-public-layout title="Tienda">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <nav aria-label="Migas de pan">
            <ol class="flex items-center gap-1 text-xs text-tenue">
                <li><a href="{{ route('inicio') }}" class="hover:text-tinta">Inicio</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-tinta">Tienda</li>
            </ol>
        </nav>

        <div class="mt-4 sm:flex sm:items-end sm:justify-between">
            <div class="max-w-lg">
                <h1 class="text-2xl font-semibold text-tinta sm:text-3xl">Tienda</h1>
                <p class="mt-2 text-sm text-suave">Elige una categoría para cotizar. Todo se fabrica bajo pedido.</p>
            </div>

            <p class="mt-4 text-sm text-tenue sm:mt-0">{{ $total === 1 ? '1 categoría' : $total.' categorías' }}</p>
        </div>

        <nav aria-label="Filtrar por tipo de cotización" class="mt-6">
            <ul class="flex flex-wrap gap-2">
                @foreach ($filtros as $opcion)
                    <li>
                        <a href="{{ $opcion['url'] }}" @if ($opcion['activo']) aria-current="true" @endif
                            @class([
                                'inline-block rounded-full border px-4 py-1.5 text-sm transition',
                                'border-boton bg-boton text-boton-texto' => $opcion['activo'],
                                'border-linea-fuerte text-cuerpo hover:bg-realce' => ! $opcion['activo'],
                            ])>{{ $opcion['texto'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="mt-6">
            <x-aviso-cotizacion />
        </div>

        @if ($categorias->isEmpty())
            <p class="mt-10 text-sm text-suave">No hay categorías con ese filtro.</p>
        @else
            <ul class="mt-8 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($categorias as $slug => $categoria)
                    @php
                        $automatico = ($categoria['precio'] ?? 'manual') === 'automatico';
                    @endphp

                    <li>
                        <article class="group relative rounded-lg has-[a:focus-visible]:ring-2 has-[a:focus-visible]:ring-enfasis has-[a:focus-visible]:ring-offset-4 has-[a:focus-visible]:ring-offset-lienzo">
                            <div class="relative flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-bloque text-enfasis">
                                @if ($automatico)
                                    <p class="absolute start-2 top-2 z-10 rounded-full bg-lienzo px-2 py-1 text-xs font-medium text-tinta">Precio automático</p>
                                @endif

                                <x-categoria-media :slug="$slug" :nombre="$categoria['nombre']" />
                            </div>

                            <h2 class="mt-3 text-sm font-medium text-tinta">
                                <a href="{{ route('tienda.categoria', $slug) }}" class="after:absolute after:inset-0 focus-visible:outline-none">{{ $categoria['nombre'] }}</a>
                            </h2>
                            <p class="mt-1 text-xs text-suave">{{ $categoria['descripcion'] ?? 'Hecho a tu medida' }}</p>
                            <p class="mt-1 text-sm font-medium text-enfasis">{{ $automatico ? 'Precio sugerido al cotizar' : 'El taller te da el precio' }}</p>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-public-layout>
