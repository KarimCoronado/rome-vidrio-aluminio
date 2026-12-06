{{--
    Tarjetas del taller para el administrador: lo que ven en su panel y en la página de administración.
    "url" => null significa que esa parte todavía no está disponible: se muestra con una etiqueta y sin botón.
    La agenda del local se agrega después de la entrega del proyecto.
--}}
@php
    // Cuántas cotizaciones esperan respuesta del taller: es lo primero que quiere ver quien administra.
    $pendientes = \App\Models\Quote::where('status', 'pendiente')->count();

    $tarjetas = [
        [
            'titulo' => 'Cotizaciones de clientes',
            'texto' => 'Revisa lo que piden los clientes, confirma o ajusta los precios y respóndeles.',
            'url' => route('admin.quotes.index'),
            'boton' => 'Administrar cotizaciones',
            'etiqueta' => $pendientes > 0 ? $pendientes.' '.($pendientes === 1 ? 'pendiente' : 'pendientes') : null,
        ],
        [
            'titulo' => 'Materiales',
            'texto' => 'Alta, baja y precios de los materiales del catálogo, y los tipos en que se agrupan.',
            'url' => route('admin.materials.index'),
            'boton' => 'Administrar materiales',
            'etiqueta' => null,
            'secundario' => ['texto' => 'Tipos de material', 'url' => route('admin.material-types.index')],
        ],
        [
            'titulo' => 'Agenda',
            'texto' => 'Citas para tomar medidas y agenda del local.',
            'url' => null,
            'boton' => null,
            'etiqueta' => 'Próximamente',
        ],
    ];
@endphp

<div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($tarjetas as $tarjeta)
        <section class="flex flex-col rounded-lg bg-lienzo p-6 shadow-sm">
            <div class="flex items-start justify-between gap-3">
                <h2 class="font-semibold text-tinta">{{ $tarjeta['titulo'] }}</h2>
                @if ($tarjeta['etiqueta'])
                    <span class="shrink-0 rounded-full bg-bloque px-2.5 py-0.5 text-xs font-medium text-suave">{{ $tarjeta['etiqueta'] }}</span>
                @endif
            </div>
            <p class="mt-1 flex-1 text-sm text-suave">{{ $tarjeta['texto'] }}</p>

            @if ($tarjeta['url'])
                <a href="{{ $tarjeta['url'] }}"
                    class="mt-4 inline-block self-start rounded-md bg-boton px-4 py-2 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">{{ $tarjeta['boton'] }}</a>
            @endif

            @isset($tarjeta['secundario'])
                <a href="{{ $tarjeta['secundario']['url'] }}"
                    class="mt-3 self-start text-sm text-suave underline transition hover:text-tinta">{{ $tarjeta['secundario']['texto'] }}</a>
            @endisset
        </section>
    @endforeach
</div>
