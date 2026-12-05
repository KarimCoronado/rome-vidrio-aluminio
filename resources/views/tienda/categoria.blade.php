{{--
    Detalle de una categoría. Estructura adaptada de la página de producto de la plantilla Storefront
    de HyperUI (licencia MIT, https://hyperui.dev): imagen a la izquierda, datos y acción a la derecha.
    En lugar de "Agregar al carrito" aquí va la solicitud de cotización.

    Variables: $slug, $categoria (reglas de config/catalogo.php), $materiales, $medidas, $formas, $tonos, $otras.
--}}
@php
    $nombre = $categoria['nombre'];
    $automatico = ($categoria['precio'] ?? 'manual') === 'automatico';
    $descripcion = $categoria['descripcion'] ?? 'Hecho a tu medida: cuéntanos qué necesitas y el taller lo fabrica.';

    $formasDeLaCategoria = $categoria['formas'] ?? [];
    $nombresDeFormas = collect($formasDeLaCategoria)->map(fn ($forma) => $formas[$forma] ?? $forma)->implode(', ');
    $conFormasRedondas = count(array_intersect($formasDeLaCategoria, ['media_luna', 'circulo'])) > 0;

    $marco = $categoria['marco'] ?? 'no';
    $nombresDeTonos = collect($tonos)->implode(', ');
    $detalleDelMarco = $nombresDeTonos !== '' ? ' (tonos: '.$nombresDeTonos.')' : '';

    // "3.00" se muestra como "3 mm"; sin espesor solo se muestra el color.
    $listaDeMateriales = $materiales->map(function ($material) {
        $espesor = $material->thickness_mm !== null
            ? rtrim(rtrim(number_format((float) $material->thickness_mm, 2, '.', ''), '0'), '.').' mm'
            : null;

        return [
            'nombre' => $material->name,
            'detalle' => collect([$espesor, $material->color])->filter()->implode(' · '),
        ];
    });
@endphp

<x-public-layout :title="$nombre">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
        <nav aria-label="Migas de pan">
            <ol class="flex flex-wrap items-center gap-1 text-xs text-gray-500">
                <li><a href="{{ route('inicio') }}" class="hover:text-gray-800">Inicio</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('tienda') }}" class="hover:text-gray-800">Tienda</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-gray-800">{{ $nombre }}</li>
            </ol>
        </nav>

        <div class="mt-6 grid gap-10 lg:grid-cols-2 lg:gap-16">
            <div>
                {{-- Cuando el taller entregue la foto, aparece aquí sola (public/images/categorias/{slug}.jpg). --}}
                <div class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-[var(--marca-suave)] text-[var(--marca)]">
                    <x-categoria-media :slug="$slug" :nombre="$nombre" icono-clase="size-32" />
                </div>
            </div>

            <div>
                <h1 class="text-2xl font-semibold text-gray-900 sm:text-3xl">{{ $nombre }}</h1>

                <p class="mt-3 inline-block rounded-full bg-[var(--marca-suave)] px-3 py-1 text-xs font-medium text-[var(--marca)]">
                    {{ $automatico ? 'Precio sugerido al cotizar' : 'El taller te da el precio' }}
                </p>

                <p class="mt-4 text-gray-600">{{ $descripcion }}</p>

                <div class="mt-6 rounded-lg border border-gray-200 p-6">
                    @auth
                        {{-- Aquí se conecta el formulario de cotización en el siguiente commit. --}}
                        <p class="text-sm text-gray-600">Muy pronto podrás pedir tu cotización aquí mismo. Mientras tanto, escríbenos por WhatsApp.</p>

                        <div class="mt-4 flex flex-wrap gap-3">
                            <button type="button" disabled
                                class="cursor-not-allowed rounded-md bg-marca-azul px-6 py-3 text-sm font-medium text-white opacity-50">Cotizar {{ mb_strtolower($nombre) }}</button>
                            <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener"
                                class="rounded-md border border-gray-300 px-6 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Escribir por WhatsApp</a>
                        </div>
                    @else
                        <p class="text-sm text-gray-600">Para pedir una cotización necesitas una cuenta. Es gratis y solo toma un minuto.</p>

                        <div class="mt-4 flex flex-wrap gap-3">
                            <a href="{{ route('login') }}"
                                class="rounded-md bg-marca-azul px-6 py-3 text-sm font-medium text-white transition hover:bg-marca-noche">Inicia sesión para cotizar</a>

                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                    class="rounded-md border border-gray-300 px-6 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50">Crear cuenta</a>
                            @endif
                        </div>

                        <p class="mt-4 text-sm text-gray-600">
                            ¿Prefieres hablar con alguien?
                            <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener" class="text-[var(--marca)] underline">Escríbenos por WhatsApp</a>.
                        </p>
                    @endauth
                </div>

                <ul class="mt-6 space-y-2 border-t border-gray-200 pt-6 text-sm text-gray-600">
                    <li class="flex gap-2">
                        <span aria-hidden="true" class="text-[var(--terracota)]">✓</span>
                        <span>Todo se fabrica bajo pedido, a la medida de tu proyecto.</span>
                    </li>

                    @if ($automatico && $medidas)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-[var(--terracota)]">✓</span>
                            <span>Medidas desde {{ $medidas['minimo_cm'] }} × {{ $medidas['minimo_cm'] }} cm hasta {{ $medidas['lado_corto_maximo_cm'] }} × {{ $medidas['lado_largo_maximo_cm'] }} cm.</span>
                        </li>
                    @endif

                    @if ($nombresDeFormas !== '')
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-[var(--terracota)]">✓</span>
                            <span>Formas disponibles: {{ $nombresDeFormas }}.</span>
                        </li>
                    @endif

                    @if ($conFormasRedondas)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-[var(--terracota)]">✓</span>
                            <span>El círculo y la media luna se cotizan por el rectángulo que los contiene, por el cristal que se desperdicia al cortarlos.</span>
                        </li>
                    @endif

                    @if ($marco === 'obligatorio')
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-[var(--terracota)]">✓</span>
                            <span>Incluye marco{{ $detalleDelMarco }}.</span>
                        </li>
                    @elseif ($marco === 'opcional')
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-[var(--terracota)]">✓</span>
                            <span>Marco opcional{{ $detalleDelMarco }}.</span>
                        </li>
                    @endif

                    @if ($categoria['instalacion'] ?? false)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-[var(--terracota)]">✓</span>
                            <span>Instalación opcional, se cotiza junto con el pedido.</span>
                        </li>
                    @endif

                    @if ($automatico)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-[var(--terracota)]">✓</span>
                            <span>Los precios no incluyen IVA.</span>
                        </li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="mt-16 grid gap-10 lg:grid-cols-2 lg:gap-16">
            <section aria-labelledby="como-cotizamos">
                <h2 id="como-cotizamos" class="text-lg font-semibold text-gray-900">Cómo cotizamos</h2>

                <ol class="mt-4 space-y-3 text-sm text-gray-600">
                    <li class="flex gap-3">
                        <span aria-hidden="true" class="font-semibold text-[var(--terracota)]">1.</span>
                        <span>Inicia sesión o crea tu cuenta.</span>
                    </li>

                    @if ($automatico)
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-[var(--terracota)]">2.</span>
                            <span>Captura la medida, la forma y el material de cada pieza. Puedes agregar varias en la misma cotización.</span>
                        </li>
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-[var(--terracota)]">3.</span>
                            <span>El sistema calcula un precio sugerido.</span>
                        </li>
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-[var(--terracota)]">4.</span>
                            <span>El taller revisa tu solicitud y confirma o ajusta el precio.</span>
                        </li>
                    @else
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-[var(--terracota)]">2.</span>
                            <span>Cuéntanos qué necesitas: medidas aproximadas y cualquier detalle del proyecto.</span>
                        </li>
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-[var(--terracota)]">3.</span>
                            <span>El taller revisa tu solicitud y te da el precio.</span>
                        </li>
                    @endif
                </ol>
            </section>

            @if ($listaDeMateriales->isNotEmpty())
                <section aria-labelledby="materiales-disponibles">
                    <h2 id="materiales-disponibles" class="text-lg font-semibold text-gray-900">Materiales disponibles</h2>

                    <ul class="mt-4 divide-y divide-gray-200 rounded-lg border border-gray-200 text-sm">
                        @foreach ($listaDeMateriales as $material)
                            <li class="flex items-center justify-between gap-4 px-4 py-3">
                                <span class="font-medium text-gray-900">{{ $material['nombre'] }}</span>
                                <span class="text-gray-500">{{ $material['detalle'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        @if ($otras->isNotEmpty())
            <section aria-labelledby="otras-categorias" class="mt-16">
                <h2 id="otras-categorias" class="text-lg font-semibold text-gray-900">Otras categorías</h2>

                <ul class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-4">
                    @foreach ($otras as $otraSlug => $otra)
                        <li>
                            <a href="{{ route('tienda.categoria', $otraSlug) }}" class="group block">
                                <div class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-[var(--marca-suave)] text-[var(--marca)]">
                                    <x-categoria-media :slug="$otraSlug" :nombre="$otra['nombre']" icono-clase="size-14" />
                                </div>
                                <p class="mt-3 text-sm font-medium text-gray-900">{{ $otra['nombre'] }}</p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-public-layout>