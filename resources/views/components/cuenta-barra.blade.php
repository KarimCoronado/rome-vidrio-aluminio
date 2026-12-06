{{--
    Barra de la cuenta: va debajo del encabezado del sitio en el panel, el perfil y la administración.
    Lo primero es el botón para volver a la página principal, para que quien inicia sesión nunca
    tenga que escribir la dirección a mano. El resto son los enlaces de su cuenta (y los de administración
    solo si la regla manage-catalog lo permite).
--}}
@php
    $enlaces = [
        ['texto' => 'Mi panel', 'url' => route('dashboard'), 'activo' => request()->routeIs('dashboard')],
        ['texto' => 'Perfil', 'url' => route('profile.edit'), 'activo' => request()->routeIs('profile.*')],
    ];

    // El taller atiende las cotizaciones de todos desde su panel; las personales son del cliente.
    if (! Gate::allows('manage-catalog')) {
        $enlaces[] = ['texto' => 'Mis cotizaciones', 'url' => route('quotes.index'), 'activo' => request()->routeIs('quotes.*')];
    }

    if (Gate::allows('manage-catalog')) {
        $enlaces[] = ['texto' => 'Administración', 'url' => route('admin.index'), 'activo' => request()->routeIs('admin.index')];
        $enlaces[] = ['texto' => 'Cotizaciones', 'url' => route('admin.quotes.index'), 'activo' => request()->routeIs('admin.quotes.*')];
        $enlaces[] = ['texto' => 'Materiales', 'url' => route('admin.materials.index'), 'activo' => request()->routeIs('admin.materials.*')];
        $enlaces[] = ['texto' => 'Tipos de material', 'url' => route('admin.material-types.index'), 'activo' => request()->routeIs('admin.material-types.*')];
    }
@endphp

<div class="border-b border-linea bg-bloque">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center gap-x-6 gap-y-3 px-4 py-3 sm:px-6 lg:px-8">
        <a href="{{ route('inicio') }}"
            class="inline-flex items-center gap-2 rounded-md bg-boton px-4 py-2 text-sm font-semibold text-boton-texto transition hover:bg-boton-hover">
            <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Volver a la página principal
        </a>

        <nav aria-label="Mi cuenta">
            <ul class="flex flex-wrap gap-x-5 gap-y-1 text-sm">
                @foreach ($enlaces as $enlace)
                    <li>
                        <a href="{{ $enlace['url'] }}" @class(['transition hover:text-tinta', 'font-semibold text-tinta underline decoration-2 underline-offset-8' => $enlace['activo'], 'text-suave' => ! $enlace['activo']])>{{ $enlace['texto'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <form method="POST" action="{{ route('logout') }}" class="ms-auto">
            @csrf
            <button type="submit" class="text-sm text-suave underline transition hover:text-tinta">Cerrar sesión</button>
        </form>
    </div>
</div>
