{{--
    Detalle de una categoría. Estructura adaptada de la página de producto de la plantilla Storefront
    de HyperUI (licencia MIT, https://hyperui.dev): imagen a la izquierda, datos y acción a la derecha.
    En lugar de "Agregar al carrito" aquí va la solicitud de cotización.

    Variables: $slug, $categoria (reglas de config/catalogo.php), $materiales, $medidas, $formas, $tonos, $otras.
--}}
@php
    $nombre = $categoria['nombre'];
    $trabajos = config('galeria.trabajos.'.$slug, []);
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
            <ol class="flex flex-wrap items-center gap-1 text-xs text-tenue">
                <li><a href="{{ route('inicio') }}" class="hover:text-tinta">Inicio</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ route('tienda') }}" class="hover:text-tinta">Tienda</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-tinta">{{ $nombre }}</li>
            </ol>
        </nav>

        <div class="mt-6 grid gap-10 lg:grid-cols-2 lg:gap-16">
            <div>
                {{-- Cuando el taller entregue la foto, aparece aquí sola (public/images/categorias/{slug}.jpg). --}}
                <div class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-bloque text-enfasis">
                    <x-categoria-media :slug="$slug" :nombre="$nombre" icono-clase="size-32" />
                </div>
            </div>

            <div>
                <h1 class="text-2xl font-semibold text-tinta sm:text-3xl">{{ $nombre }}</h1>

                <p class="mt-3 inline-block rounded-full bg-bloque px-3 py-1 text-xs font-medium text-enfasis">
                    {{ $automatico ? 'Precio sugerido al cotizar' : 'El taller te da el precio' }}
                </p>

                <p class="mt-4 text-suave">{{ $descripcion }}</p>

                <div class="mt-6 rounded-lg border border-linea p-6">
                    @auth
                        <p class="text-sm text-suave">
                            {{ $automatico ? 'Captura las medidas y mira el precio sugerido al momento.' : 'Cuéntanos qué necesitas y el taller te da el precio.' }}
                        </p>

                        <div class="mt-4 flex flex-wrap gap-3">
                            <a href="{{ route('quotes.create', ['categoria' => $slug]) }}"
                                class="rounded-md bg-boton px-6 py-3 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">Cotizar {{ mb_strtolower($nombre) }}</a>
                            <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener"
                                class="rounded-md border border-linea-fuerte px-6 py-3 text-sm font-medium text-cuerpo transition hover:bg-realce">Escribir por WhatsApp</a>
                        </div>
                    @else
                        <p class="text-sm text-suave">Para pedir una cotización necesitas una cuenta. Es gratis y solo toma un minuto.</p>

                        <div class="mt-4 flex flex-wrap gap-3">
                            {{-- Crear cuenta es el botón principal (lleno); iniciar sesión queda con contorno azul. --}}
                            @if (Route::has('register'))
                                <a href="{{ route('register') }}"
                                    class="rounded-md bg-boton px-6 py-3 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">Crear cuenta</a>
                            @endif

                            <a href="{{ route('login') }}"
                                class="rounded-md border-2 border-enfasis px-6 py-2.5 text-sm font-semibold text-enfasis transition hover:bg-enfasis hover:text-boton-texto">Inicia sesión para cotizar</a>
                        </div>

                        <p class="mt-4 text-sm text-suave">
                            ¿Prefieres hablar con alguien?
                            <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener" class="text-enfasis underline">Escríbenos por WhatsApp</a>.
                        </p>
                    @endauth
                </div>

                <ul class="mt-6 space-y-2 border-t border-linea pt-6 text-sm text-suave">
                    <li class="flex gap-2">
                        <span aria-hidden="true" class="text-detalle">✓</span>
                        <span>Todo se fabrica bajo pedido, a la medida de tu proyecto.</span>
                    </li>

                    @if ($automatico && $medidas)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-detalle">✓</span>
                            <span>Medidas desde {{ $medidas['minimo_cm'] }} × {{ $medidas['minimo_cm'] }} cm hasta {{ $medidas['lado_corto_maximo_cm'] }} × {{ $medidas['lado_largo_maximo_cm'] }} cm.</span>
                        </li>
                    @endif

                    @if ($nombresDeFormas !== '')
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-detalle">✓</span>
                            <span>Formas disponibles: {{ $nombresDeFormas }}.</span>
                        </li>
                    @endif

                    @if ($conFormasRedondas)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-detalle">✓</span>
                            <span>El círculo y la media luna se cotizan por el rectángulo que los contiene, por el cristal que se desperdicia al cortarlos.</span>
                        </li>
                    @endif

                    @if ($marco === 'obligatorio')
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-detalle">✓</span>
                            <span>Incluye marco{{ $detalleDelMarco }}.</span>
                        </li>
                    @elseif ($marco === 'opcional')
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-detalle">✓</span>
                            <span>Marco opcional{{ $detalleDelMarco }}.</span>
                        </li>
                    @endif

                    @if ($categoria['instalacion'] ?? false)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-detalle">✓</span>
                            <span>Instalación opcional, se cotiza junto con el pedido.</span>
                        </li>
                    @endif

                    @if ($automatico)
                        <li class="flex gap-2">
                            <span aria-hidden="true" class="text-detalle">✓</span>
                            <span>Los precios no incluyen IVA.</span>
                        </li>
                    @endif
                </ul>
            </div>
        </div>

        <div class="mt-16 grid gap-10 lg:grid-cols-2 lg:gap-16">
            <section aria-labelledby="como-cotizamos">
                <h2 id="como-cotizamos" class="text-lg font-semibold text-tinta">Cómo cotizamos</h2>

                <ol class="mt-4 space-y-3 text-sm text-suave">
                    <li class="flex gap-3">
                        <span aria-hidden="true" class="font-semibold text-detalle">1.</span>
                        <span>Inicia sesión o crea tu cuenta.</span>
                    </li>

                    @if ($automatico)
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-detalle">2.</span>
                            <span>Captura la medida, la forma y el material de cada pieza. Puedes agregar varias en la misma cotización.</span>
                        </li>
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-detalle">3.</span>
                            <span>El sistema calcula un precio sugerido.</span>
                        </li>
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-detalle">4.</span>
                            <span>El taller revisa tu solicitud y confirma o ajusta el precio.</span>
                        </li>
                    @else
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-detalle">2.</span>
                            <span>Cuéntanos qué necesitas: medidas aproximadas y cualquier detalle del proyecto.</span>
                        </li>
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="font-semibold text-detalle">3.</span>
                            <span>El taller revisa tu solicitud y te da el precio.</span>
                        </li>
                    @endif
                </ol>
            </section>

            @if ($listaDeMateriales->isNotEmpty())
                <section aria-labelledby="materiales-disponibles">
                    <h2 id="materiales-disponibles" class="text-lg font-semibold text-tinta">Materiales disponibles</h2>

                    <ul class="mt-4 divide-y divide-linea rounded-lg border border-linea text-sm">
                        @foreach ($listaDeMateriales as $material)
                            <li class="flex items-center justify-between gap-4 px-4 py-3">
                                <span class="font-medium text-tinta">{{ $material['nombre'] }}</span>
                                <span class="text-tenue">{{ $material['detalle'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>

        @if (count($trabajos) > 0)
            <section aria-labelledby="trabajos-realizados" class="mt-16">
                <h2 id="trabajos-realizados" class="text-lg font-semibold text-tinta">Trabajos realizados</h2>
                <p class="mt-1 text-sm text-suave">Algunos proyectos que hemos fabricado e instalado. Toca una foto para verla más grande.</p>

                {{-- Columnas CSS: cada foto conserva su proporción (hay verticales y horizontales) y no se recorta. --}}
                <ul class="mt-6 columns-2 gap-3 sm:columns-3 lg:columns-4">
                    @foreach ($trabajos as $trabajo)
                        <li class="mb-3 break-inside-avoid">
                            {{-- Sin JavaScript, el enlace abre la foto grande; con JavaScript se abre en el visor. --}}
                            <a href="{{ asset($trabajo['grande']) }}" data-galeria-abrir data-alt="{{ $trabajo['alt'] }}"
                                class="group block overflow-hidden rounded-lg bg-bloque focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-enfasis focus-visible:ring-offset-2 focus-visible:ring-offset-lienzo">
                                <img src="{{ asset($trabajo['mini']) }}" alt="{{ $trabajo['alt'] }}"
                                    width="{{ $trabajo['ancho'] }}" height="{{ $trabajo['alto'] }}" loading="lazy"
                                    class="h-auto w-full transition duration-500 group-hover:scale-105">
                                <span class="sr-only">Ampliar foto</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            <dialog id="galeria-visor" aria-label="Foto ampliada"
                class="m-auto max-h-[92vh] w-fit max-w-[92vw] overflow-hidden rounded-lg border border-linea bg-lienzo p-0 text-tinta shadow-xl backdrop:bg-black/75">
                <figure>
                    <img alt="" class="mx-auto max-h-[76vh] w-auto max-w-full object-contain">
                    <figcaption class="px-4 py-3 text-sm text-suave"></figcaption>
                </figure>

                <form method="dialog" class="absolute end-2 top-2">
                    <button type="submit" aria-label="Cerrar foto"
                        class="rounded-full bg-lienzo px-3 py-1 text-sm font-medium text-tinta ring-1 ring-linea-fuerte transition hover:bg-realce focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-enfasis">Cerrar ✕</button>
                </form>
            </dialog>

            <script>
                (function () {
                    var visor = document.getElementById('galeria-visor');
                    if (!visor || typeof visor.showModal !== 'function') { return; }

                    var imagen = visor.querySelector('img');
                    var pie = visor.querySelector('figcaption');

                    document.querySelectorAll('[data-galeria-abrir]').forEach(function (enlace) {
                        enlace.addEventListener('click', function (evento) {
                            evento.preventDefault();
                            imagen.src = enlace.href;
                            imagen.alt = enlace.dataset.alt;
                            pie.textContent = enlace.dataset.alt;
                            visor.showModal();
                        });
                    });

                    // Un clic fuera de la foto (en el fondo oscuro) también cierra el visor.
                    visor.addEventListener('click', function (evento) {
                        if (evento.target === visor) { visor.close(); }
                    });
                })();
            </script>
        @endif

        @if ($otras->isNotEmpty())
            <section aria-labelledby="otras-categorias" class="mt-16">
                <h2 id="otras-categorias" class="text-lg font-semibold text-tinta">Otras categorías</h2>

                <ul class="mt-6 grid grid-cols-2 gap-x-4 gap-y-8 sm:grid-cols-4">
                    @foreach ($otras as $otraSlug => $otra)
                        <li>
                            <a href="{{ route('tienda.categoria', $otraSlug) }}" class="group block">
                                <div class="flex aspect-square w-full items-center justify-center overflow-hidden rounded-lg bg-bloque text-enfasis">
                                    <x-categoria-media :slug="$otraSlug" :nombre="$otra['nombre']" icono-clase="size-14" />
                                </div>
                                <p class="mt-3 text-sm font-medium text-tinta">{{ $otra['nombre'] }}</p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-public-layout>
