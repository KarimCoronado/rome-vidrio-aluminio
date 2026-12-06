{{--
    Layout público. Encabezado, menú móvil y pie de página adaptados de la plantilla
    Storefront de HyperUI (licencia MIT, https://hyperui.dev).

    Colores: las vistas públicas usan roles (bg-lienzo, bg-bloque, text-tinta, text-suave, text-enfasis...)
    definidos en resources/css/app.css con la paleta de la marca en modo claro y en modo oscuro.
    El modo oscuro se activa con la clase "dark" en el elemento raíz de la página; el botón del encabezado la cambia.

    Prop "claro": el área de la cuenta (panel, perfil y administración, ver layouts/app) siempre va en claro,
    sin botón de modo oscuro, porque sus pantallas todavía no tienen colores para el modo oscuro.
--}}
@props(['title' => null, 'claro' => false])

@php
    $enlaces = [
        ['texto' => 'Inicio', 'url' => route('inicio'), 'activo' => request()->routeIs('inicio')],
        ['texto' => 'Servicios', 'url' => route('inicio').'#servicios', 'activo' => false],
        ['texto' => 'Conócenos', 'url' => route('inicio').'#conocenos', 'activo' => false],
        ['texto' => 'Materiales', 'url' => route('inicio').'#materiales', 'activo' => false],
        ['texto' => 'Tienda', 'url' => route('tienda'), 'activo' => request()->routeIs('tienda')],
    ];

    // Logotipo que va junto al nombre del negocio (se configura en config/negocio.php).
    $logo = config('negocio.logos.encabezado');
@endphp

<!DOCTYPE html>
<html lang="es-MX">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}{{ config('negocio.nombre') }}</title>

    {{-- Que los controles nativos (formularios, barras de desplazamiento) sigan el tema. --}}
    <meta name="color-scheme" content="{{ $claro ? 'light' : 'light dark' }}">

    @if ($claro)
        <script>document.documentElement.classList.remove('dark')</script>
    @else
        {{-- Aplica el tema guardado (o el del sistema) antes de pintar la página para evitar un destello blanco. --}}
        <script>
            (function () {
                try {
                    var guardado = localStorage.getItem('tema');
                    var oscuro = guardado ? guardado === 'oscuro' : window.matchMedia('(prefers-color-scheme: dark)').matches;
                    document.documentElement.classList.toggle('dark', oscuro);
                } catch (e) {}
            })();
        </script>
    @endif

    {{-- Jost: alternativa gratuita a Futura, la tipografía de la marca. --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=jost:400,500,600,700&display=swap" rel="stylesheet" />

    {{-- Paleta de la marca en un solo lugar. --}}
    <style>
        :root {
            --marca: #2C3B4D;         /* azul */
            --marca-oscuro: #1B2632;  /* azul noche */
            --marca-suave: #EEE9DF;   /* crema */
            --arena: #C9C1B1;
            --acento: #FFB162;        /* naranja */
            --terracota: #A35139;
        }
    </style>

    {{-- Igual que la vista welcome de Laravel: solo se cargan los assets si existen (npm run dev o npm run build). --}}
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="flex min-h-screen flex-col bg-lienzo font-marca text-tinta antialiased">
    <header class="border-b border-linea-suave">
        <div class="mx-auto flex h-16 max-w-7xl items-center gap-3 px-4 sm:gap-6 sm:px-6 lg:px-8">
            <a href="{{ route('inicio') }}" class="flex items-center gap-2 sm:gap-3" aria-label="{{ config('negocio.nombre') }}: inicio">
                @if ($logo)
                    {{-- Decorativo: el nombre del negocio ya está escrito al lado, por eso alt vacío. --}}
                    <img src="{{ asset($logo['archivo']) }}" alt="" width="{{ $logo['ancho'] }}" height="{{ $logo['alto'] }}"
                        class="h-8 w-auto dark:invert sm:h-9">
                @endif
                <span class="text-sm font-semibold leading-tight tracking-tight text-enfasis sm:text-base">{{ config('negocio.nombre') }}</span>
            </a>

            <nav aria-label="Principal" class="hidden md:block">
                <ul class="flex items-center gap-6 text-sm text-suave">
                    @foreach ($enlaces as $enlace)
                        <li>
                            <a href="{{ $enlace['url'] }}" @class(['transition hover:text-tinta', 'font-medium text-tinta' => $enlace['activo']])>{{ $enlace['texto'] }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="ms-auto flex items-center gap-3">
                @auth
                    @if (Route::has('dashboard'))
                        <a href="{{ route('dashboard') }}" class="whitespace-nowrap text-sm text-suave hover:text-tinta">Mi cuenta</a>
                    @endif

                    {{-- En el celular "Cerrar sesión" va dentro del menú. --}}
                    <form method="POST" action="{{ route('logout') }}" class="hidden md:block">
                        @csrf
                        <button type="submit" class="whitespace-nowrap text-sm text-suave hover:text-tinta">Salir</button>
                    </form>
                @else
                    @if (Route::has('login'))
                        <a href="{{ route('login') }}" class="whitespace-nowrap text-sm text-suave hover:text-tinta">Ingresar</a>
                    @endif

                    {{-- Botón lleno para que el registro se note; en pantallas chicas va dentro del menú. --}}
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="hidden whitespace-nowrap rounded-md bg-boton px-3 py-1.5 text-sm font-medium text-boton-texto transition hover:bg-boton-hover md:inline-block">Crear cuenta</a>
                    @endif
                @endauth

                @unless ($claro)
                    <button type="button" id="theme-toggle" aria-pressed="false"
                        class="rounded-md p-2 text-suave transition hover:bg-realce hover:text-tinta focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-enfasis">
                        <span class="sr-only">Modo oscuro</span>
                        {{-- Luna: se ve en modo claro. --}}
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="size-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.72 9.72 0 0 1 18 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 0 0 3 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 0 0 9.002-5.998Z" />
                        </svg>
                        {{-- Sol: se ve en modo oscuro. --}}
                        <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="hidden size-5 dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386-1.591 1.591M21 12h-2.25m-.386 6.364-1.591-1.591M12 18.75V21m-4.773-4.227-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z" />
                        </svg>
                    </button>
                @endunless

                <button type="button" id="nav-toggle" aria-expanded="false" aria-controls="mobile-nav"
                    class="rounded-md p-2 text-suave transition hover:bg-realce md:hidden">
                    <span class="sr-only">Abrir o cerrar el menú</span>
                    <svg aria-hidden="true" xmlns="http://www.w3.org/2000/svg" class="size-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>
            </div>
        </div>

        <nav id="mobile-nav" hidden aria-label="Principal móvil" class="border-t border-linea-suave md:hidden">
            <ul class="space-y-1 px-4 py-4 text-sm">
                @foreach ($enlaces as $enlace)
                    <li>
                        <a href="{{ $enlace['url'] }}" @class(['block rounded-lg px-3 py-2 hover:bg-realce', 'bg-realce font-medium text-tinta' => $enlace['activo'], 'text-suave' => ! $enlace['activo']])>{{ $enlace['texto'] }}</a>
                    </li>
                @endforeach

                @guest
                    @if (Route::has('register'))
                        <li class="pt-2">
                            <a href="{{ route('register') }}" class="block rounded-lg bg-boton px-3 py-2 text-center font-medium text-boton-texto transition hover:bg-boton-hover">Crear cuenta</a>
                        </li>
                    @endif
                @endguest

                @auth
                    <li class="pt-2">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full rounded-lg px-3 py-2 text-left text-suave hover:bg-realce">Cerrar sesión</button>
                        </form>
                    </li>
                @endauth
            </ul>
        </nav>
    </header>

    <main @class(['flex-1', 'bg-realce' => $claro])>
        {{ $slot }}
    </main>

    <footer @class(['bg-[var(--marca-oscuro)] text-[var(--marca-suave)] dark:border-t dark:border-white/10', 'mt-16' => ! $claro])>
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <div class="grid gap-8 sm:grid-cols-3">
                <div>
                    <p class="text-sm font-semibold">{{ config('negocio.nombre') }}</p>
                    <p class="mt-2 text-sm text-[var(--arena)]">{{ config('negocio.eslogan') }}</p>

                    <ul class="mt-4 flex gap-4 text-sm">
                        <li><a href="{{ config('negocio.instagram_url') }}" target="_blank" rel="noopener" class="text-[var(--acento)] underline">Instagram</a></li>
                        <li><a href="{{ config('negocio.facebook_url') }}" target="_blank" rel="noopener" class="text-[var(--acento)] underline">Facebook</a></li>
                    </ul>
                </div>

                <div>
                    <h2 class="text-sm font-medium">Visítanos</h2>
                    <p class="mt-2 text-sm text-[var(--arena)]">{{ config('negocio.direccion') }}</p>
                    @if (config('negocio.horario'))
                        <p class="mt-1 text-sm text-[var(--arena)]">{{ config('negocio.horario') }}</p>
                    @endif
                    <a href="{{ config('negocio.maps_url') }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm text-[var(--acento)] underline">Ver en Google Maps</a>
                </div>

                <div>
                    <h2 class="text-sm font-medium">Escríbenos</h2>
                    <p class="mt-2 text-sm text-[var(--arena)]">WhatsApp: {{ config('negocio.telefono') }}</p>
                    <p class="mt-1 text-sm text-[var(--arena)]">
                        <a href="mailto:{{ config('negocio.correo') }}" class="underline">{{ config('negocio.correo') }}</a>
                    </p>
                    <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener" class="mt-2 inline-block text-sm text-[var(--acento)] underline">Abrir conversación</a>
                </div>
            </div>

            <p class="mt-10 border-t border-white/10 pt-6 text-xs text-[var(--arena)]">&copy; {{ date('Y') }} {{ config('negocio.nombre') }}</p>
        </div>
    </footer>

    <a href="{{ config('negocio.whatsapp_url') }}" target="_blank" rel="noopener"
        class="fixed bottom-4 end-4 z-20 rounded-full bg-green-700 px-4 py-3 text-sm font-medium text-white shadow-lg transition hover:bg-green-800">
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

        // Modo oscuro: la clase "dark" ya la puso el script de la cabecera; aquí solo se cambia y se recuerda.
        const themeToggle = document.getElementById('theme-toggle')
        const raiz = document.documentElement

        // En las pantallas "claro" (la cuenta) no hay botón.
        if (themeToggle) {
            themeToggle.setAttribute('aria-pressed', String(raiz.classList.contains('dark')))

            themeToggle.addEventListener('click', () => {
                const oscuro = !raiz.classList.contains('dark')

                raiz.classList.toggle('dark', oscuro)
                themeToggle.setAttribute('aria-pressed', String(oscuro))

                try {
                    localStorage.setItem('tema', oscuro ? 'oscuro' : 'claro')
                } catch (e) {}
            })
        }
    </script>
</body>
</html>