{{--
    Layout público. Encabezado, menú móvil y pie de página adaptados de la plantilla
    Storefront de HyperUI (licencia MIT, https://hyperui.dev).
--}}
@props(['title' => null])

@php
    $enlaces = [
        ['texto' => 'Inicio', 'url' => route('inicio'), 'activo' => request()->routeIs('inicio')],
        ['texto' => 'Conócenos', 'url' => route('inicio').'#conocenos', 'activo' => false],
        ['texto' => 'Materiales', 'url' => route('inicio').'#materiales', 'activo' => false],
        ['texto' => 'Tienda', 'url' => route('tienda'), 'activo' => request()->routeIs('tienda')],
    ];
@endphp

<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}{{ config('negocio.nombre') }}</title>

    {{-- Colores de la marca en un solo lugar: se cambian aquí cuando lleguen los hex oficiales. --}}
    <style>
        :root {
            --marca: #047857;
            --marca-oscuro: #065f46;
            --marca-suave: #ecfdf5;
        }
    </style>

    {{-- Igual que la vista welcome de Laravel: solo se cargan los assets si existen (npm run dev o npm run build). --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="flex min-h-screen flex-col bg-white text-gray-900 antialiased">
    <header class="border-b border-gray-100">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-6 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('inicio') }}" class="text-sm font-semibold tracking-tight text-[var(--marca)]">
                {{ config('negocio.nombre') }}
            </a>

            <nav aria-label="Principal" class="hidden md:block">
                <ul class="flex items-center gap-6 text-sm text-gray-600">
                    @foreach ($enlaces as $enlace)
                        <li>
                            <a href="{{ $enlace['url'] }}" @class(['transition hover:text-gray-900', 'font-medium text-gray-900' => $enlace['activo']])>{{ $enlace['texto'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="ms-auto flex items-center gap-3">
                @auth
                    @if (Route::has('dashboard'))
                        <a href="{{ route('dashboard') }}" class="text-sm text-gray-600 hover:text-gray-900">Mi cuenta</a>
                    @endif
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="text-sm text-gray-600 hover:text-gray-900">Ingresar</a>
                    @endif
                @endauth

                <button type="button" id="nav-toggle" aria-expanded="false" aria-controls="mobile-nav"
                    class="rounded-md p-2 text-gray-600 transition hover:bg-gray-100 md:hidden">
                    <span class="sr-only">Abrir o cerrar el menú</span>
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
            </div>
        </div>

        <nav id="mobile-nav" hidden aria-label="Principal móvil" class="border-t border-gray-100 md:hidden">
            <ul class="space-y-1 px-4 py-4 text-sm">
                @foreach ($enlaces as $enlace)
                    <li>
                        <a href="{{ $enlace['url'] }}" @class(['block rounded-lg px-3 py-2 hover:bg-gray-50', 'bg-gray-100 font-medium text-gray-900' => $enlace['activo'], 'text-gray-600' => ! $enlace['activo']])>{{ $enlace['texto'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </header>

    <main class="flex-1">
        {{ $slot }}
    </main>

    <footer class="mt-16 border-t border-gray-100 bg-gray-50">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-8 sm:grid-cols-3">
                <div>
                    <p class="text-sm font-semibold text-gray-900">{{ config('negocio.nombre') }}</p>
                    <p class="mt-2 text-sm text-gray-500">{{ config('negocio.eslogan') }}</p>
                </div>

                <div>
                    <h2 class="text-sm font-medium text-gray-900">Visítanos</h2>
                    <p class="mt-2 text-sm text-gray-500">{{ config('negocio.direccion') }}</p>
                    <p class="mt-1 text-sm text-gray-500">{{ config('negocio.horario') }}</p>
                    <a href="{{ config('negocio.maps_url') }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm text-[var(--marca)] underline">Ver en Google Maps</a>
                </div>

                <div>
                    <h2 class="text-sm font-medium text-gray-900">Escríbenos</h2>
                    <p class="mt-2 text-sm text-gray-500">WhatsApp: +{{ config('negocio.whatsapp') }}</p>
                    <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm text-[var(--marca)] underline">Abrir conversación</a>
                </div>
            </div>

            <p class="mt-10 border-t border-gray-200 pt-6 text-xs text-gray-500">&copy; {{ date('Y') }} {{ config('negocio.nombre') }}</p>
        </div>
    </footer>

    <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener"
        class="fixed bottom-4 end-4 z-20 rounded-full bg-green-600 px-4 py-3 text-sm font-medium text-white shadow-lg transition hover:bg-green-700">
        Asesoría por WhatsApp
    </a>

    <script>
        const navToggle = document.getElementById('nav-toggle')
        const mobileNav = document.getElementById('mobile-nav')

        function setNavOpen(isOpen) {
            navToggle.setAttribute('aria-expanded', String(isOpen))
            mobileNav.hidden = !isOpen
        }

        navToggle.addEventListener('click', () => {
            setNavOpen(navToggle.getAttribute('aria-expanded') !== 'true')
        })

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !mobileNav.hidden) {
                setNavOpen(false)
                navToggle.focus()
            }
        })
    </script>
</body>
</html>
