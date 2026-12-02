<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio') · ASEIS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="interfaz-aseis min-h-screen bg-fondo-200 text-noche-900">
    @php
        $iconos = [
            'inicio' => 'M3 11l9-8 9 8M5 10v10h14V10',
            'matematica' => 'M6 3h12v18H6zM9 7h6M9 12h.01M12 12h.01M15 12h.01M9 16h.01M12 16h.01M15 16h.01',
            'alternativas' => 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01',
            'evaluacion' => 'M4 20V11M10 20V5M16 20v-8M3 20h18',
            'depreciacion' => 'M3 7l6 6 4-4 8 8M21 11v6h-6',
            'impuestos' => 'M19 5L5 19M7 7h.01M17 17h.01',
            'reemplazo' => 'M4 4v6h6M20 20v-6h-6M5.5 15a7 7 0 0 0 12 2.5M18.5 9a7 7 0 0 0-12-2.5',
            'contabilidad' => 'M5 4h14v16H5zM9 8h6M9 12h6M9 16h3',
            'costos' => 'M3 12l9-9h9v9l-9 9zM16 8h.01',
        ];
        $modulos ??= \App\Support\NavegacionEconomica::modulos();
        $secciones = ['General' => ['inicio' => ['Inicio', 'inicio']]];
        if ($modulos) {
            $secciones['Ingeniería económica'] = $modulos;
        }
        if ($modulosContables = \App\Support\NavegacionContable::modulos()) {
            $secciones['Sistemas contables'] = $modulosContables;
        }

        // Sección de la página actual para la ruta de navegación
        $seccionActual = match (true) {
            request()->routeIs('panel.*') => 'Administración',
            request()->routeIs('perfil.*') => 'Cuenta',
            request()->routeIs('contabilidad.*', 'costos.*') => 'Sistemas contables',
            request()->routeIs('economia.*', 'alternativas.*', 'cotizaciones.*', 'maqueta.*') => 'Ingeniería económica',
            default => 'Espacio de trabajo',
        };

        $usuario = auth()->user();
        $iniciales = $usuario
            ? \Illuminate\Support\Str::of($usuario->name)->explode(' ')->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('')
            : '';
        $rolesUsuario ??= $usuario ? $usuario->roles()->orderBy('nombre')->pluck('nombre') : collect();
    @endphp

    <div class="flex min-h-screen">
        <div id="fondoMenu" class="fixed inset-0 z-30 hidden bg-noche-900/50 lg:hidden"></div>

        <aside id="menuLateral"
               class="sin-scroll fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col overflow-y-auto bg-noche-900 text-slate-300 transition-transform
                      lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="brand-row">
                <a href="{{ route('inicio') }}" aria-label="ASEIS · Inicio"><img src="{{ asset('brand/aseis-azul.png') }}" alt="ASEIS, Universidad de El Salvador"></a>
                <button id="cerrarMenu" type="button" aria-label="Cerrar menú" class="lg:hidden">×</button>
            </div>

            <nav class="flex-1 space-y-4 py-5 pr-0 pl-4 text-sm">
                @foreach ($secciones as $titulo => $items)
                    <div>
                        <p class="mb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">{{ $titulo }}</p>
                        @foreach ($items as $ruta => [$nombre, $icono])
                            @php
                                $activo = request()->routeIs($ruta, $ruta.'.*')
                                    || ($icono === 'alternativas' && request()->routeIs('alternativas.*', 'cotizaciones.edit', 'maqueta.alternativas*'))
                                    || (in_array($icono, ['contabilidad', 'costos'], true) && request()->routeIs($icono.'.*'));
                            @endphp
                            <a href="{{ route($ruta) }}"
                               @if ($activo) aria-current="page" @endif
                               class="flex items-center gap-3 rounded-l-full py-2 pr-4 pl-3 transition {{ $activo ? 'bg-fondo-200 font-semibold text-petroleo-700' : 'hover:bg-white/10 hover:text-white' }}">
                                <svg aria-hidden="true" class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="{{ $iconos[$icono] }}" />
                                </svg>
                                <span class="flex-1 truncate">{{ $nombre }}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
                @canany(['usuarios.ver', 'usuarios.crear', 'roles.ver', 'permisos.ver', 'historial.ver'])
                    <div>
                        <p class="mb-1 px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Administración</p>
                        <a href="{{ route('panel.inicio') }}" @if (request()->routeIs('panel.*')) aria-current="page" @endif
                           class="flex items-center gap-3 rounded-l-full py-2 pr-4 pl-3 transition {{ request()->routeIs('panel.*') ? 'bg-fondo-200 font-semibold text-petroleo-700' : 'hover:bg-white/10 hover:text-white' }}">
                            <x-icono nombre="escudo" />
                            <span class="flex-1 truncate">Usuarios y roles</span>
                        </a>
                    </div>
                @endcanany
            </nav>
            <div class="sidebar-foot"><img src="{{ asset('brand/aseis-blanco.png') }}" alt="ASEIS" width="78"><span>Decisión de inversión</span></div>
        </aside>

        {{-- Contenido --}}
        <div id="contenidoSistema" class="flex min-w-0 flex-1 flex-col">
            <header class="barra-superior">
                <button id="botonMenu" type="button" class="rounded-xl bg-white p-2 shadow-sm lg:hidden" aria-label="Abrir menú" aria-controls="menuLateral" aria-expanded="false">
                    <svg class="h-6 w-6 text-petroleo-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <div class="min-w-0">
                    <p class="crumb">
                        <a href="{{ route('inicio') }}" class="hover:text-petroleo-600">ASEIS</a>
                        <b>/</b> {{ $seccionActual }}
                    </p>
                    <h1 class="truncate text-base font-semibold text-noche-900">@yield('titulo', 'Inicio')</h1>
                </div>

                @auth
                    <div class="ml-auto flex min-w-0 items-center gap-3">
                        <span class="chip-rol hidden md:inline-flex">
                            <x-icono nombre="calendario" class="h-4 w-4" />
                            {{ now('America/El_Salvador')->locale('es')->isoFormat('ddd D MMM YYYY') }}
                        </span>

                        <span class="hidden h-8 w-px bg-fondo-300 md:block" aria-hidden="true"></span>

                        <a href="{{ route('perfil.mostrar') }}" aria-label="Mi perfil" title="Mi perfil"
                           @if (request()->routeIs('perfil.*')) aria-current="page" @endif
                           class="group flex min-w-0 items-center gap-3 rounded-full focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-petroleo-600">
                            <span class="avatar" aria-hidden="true">{{ $iniciales }}</span>
                            <span class="hidden min-w-0 leading-tight sm:block">
                                <span class="block truncate text-sm font-semibold text-noche-900 group-hover:text-petroleo-700 group-hover:underline">{{ $usuario->name }}</span>
                                <span class="block truncate text-xs text-slate-500">{{ $rolesUsuario->isNotEmpty() ? $rolesUsuario->join(' · ') : 'Sin rol asignado' }}</span>
                            </span>
                        </a>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="boton-salir" aria-label="Cerrar sesión">
                                <svg class="h-4 w-4" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10" /></svg>
                                <span class="hidden sm:inline">Cerrar sesión</span>
                            </button>
                        </form>
                    </div>
                @else
                    @unless (request()->routeIs('login', 'login.store'))
                        <x-boton :href="route('login')" class="ml-auto shrink-0">Iniciar sesión</x-boton>
                    @endunless
                @endauth
            </header>

            <main class="flex-1 px-4 pb-8 sm:px-6 lg:px-8">
                @if (request()->routeIs('maqueta.*'))
                    <p class="mb-4 rounded bg-amber-50 p-4">Referencia histórica del Bloque A. Los precios y supuestos corresponden a la maqueta.</p>
                @endif
                @if (session('ok'))
                    <div class="mb-6 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">{{ session('ok') }}</div>
                @endif

                @if ($errors->any())
                    <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-red-800">
                        <p class="font-semibold">Revisa los datos:</p>
                        <ul class="list-disc pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('contenido')
            </main>
        </div>
    </div>

    <script>
        // Abrir y cerrar el menu lateral en pantallas pequeñas
        (function () {
            const menu = document.getElementById('menuLateral');
            const fondo = document.getElementById('fondoMenu');
            const boton = document.getElementById('botonMenu');
            const cerrar = document.getElementById('cerrarMenu');
            const contenido = document.getElementById('contenidoSistema');
            const escritorio = matchMedia('(min-width: 64rem)');

            function alternar(abrir) {
                const devolverFoco = !abrir && !escritorio.matches && menu.contains(document.activeElement);
                boton.setAttribute('aria-expanded', String(abrir));
                menu.inert = !abrir && !escritorio.matches;
                contenido.inert = abrir;
                document.body.classList.toggle('overflow-hidden', abrir);
                menu.classList.toggle('-translate-x-full', !abrir);
                fondo.classList.toggle('hidden', !abrir);
                if (abrir) cerrar.focus();
                else if (devolverFoco) boton.focus();
            }

            alternar(false);
            cerrar.addEventListener('click', () => alternar(false));
            escritorio.addEventListener('change', () => alternar(false));
            document.addEventListener('keydown', (evento) => {
                if (evento.key === 'Escape' && boton.getAttribute('aria-expanded') === 'true') alternar(false);
            });
            boton.addEventListener('click', () => alternar(true));
            fondo.addEventListener('click', () => alternar(false));
        })();
    </script>
    @stack('scripts')
</body>
</html>
