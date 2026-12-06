{{--
    Layout del área de cuenta (panel del cliente, perfil y administración).
    Usa el mismo encabezado, pie de página y paleta que el sitio público (components/public-layout)
    y le suma la barra de la cuenta, que trae el botón para volver a la página principal.
    Va siempre en claro: ver el prop "claro" del layout público.

    Uso: <x-app-layout title="Mi panel"> y, si hace falta, <x-slot name="header"> con el título de la página.
--}}
<x-public-layout :title="$attributes->get('title')" claro>
    <x-cuenta-barra />

    {{-- El cuerpo de la página va en gris claro (el layout público lo hace con "claro"): separa las tarjetas blancas. --}}
    @isset($header)
        <div class="border-b border-linea bg-lienzo">
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                {{ $header }}
            </div>
        </div>
    @endisset

    {{ $slot }}
</x-public-layout>
