<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <title>@yield('titulo') · ASEIS</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="interfaz-aseis min-h-screen bg-fondo-200 text-noche-900">
    <div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">

        {{-- Panel de marca (solo en pantallas grandes) --}}
        <aside class="login-marca hidden lg:flex">
            <div class="relative z-10 flex h-full flex-col justify-between p-12 xl:p-16">
                <img src="{{ asset('brand/aseis-blanco.png') }}" alt="ASEIS, Universidad de El Salvador" class="w-40">

                <div class="max-w-lg">
                    <h1 class="mt-4 text-4xl leading-tight font-bold tracking-tight text-white xl:text-5xl">
                        Decisiones de inversión respaldadas por datos reales.
                    </h1>
                    <p class="mt-4 text-base text-slate-300">
                        Del registro contable de la empresa a la recomendación económica, con cada cifra vinculada a su evidencia.
                    </p>

                    <ul class="mt-10 space-y-5">
                        @foreach ([
                            ['contabilidad', 'Base contable', 'Partida doble, mayor, hoja de trabajo y costos por evento.'],
                            ['evaluacion', 'Evaluación automática', 'VPN, TIR, CAUE, B/C, depreciación, impuestos y reemplazo.'],
                            ['escudo', 'Acceso por roles', 'Cada persona opera según su rol y el historial registra los cambios.'],
                        ] as [$icono, $titulo, $texto])
                            <li class="flex gap-4">
                                <span class="login-icono"><x-icono :nombre="$icono" /></span>
                                <div>
                                    <p class="font-semibold text-white">{{ $titulo }}</p>
                                    <p class="text-sm text-slate-300">{{ $texto }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>

            </div>
        </aside>

        {{-- Formulario --}}
        <main class="flex items-center justify-center bg-white px-5 py-10 sm:px-10 lg:bg-fondo-200">
            <div class="w-full max-w-md">
                <a href="{{ route('inicio') }}" class="mb-8 block w-36 lg:hidden" aria-label="ASEIS · Inicio">
                    <img src="{{ asset('brand/aseis-azul.png') }}" alt="ASEIS, Universidad de El Salvador">
                </a>

                @yield('acceso')
            </div>
        </main>
    </div>

    @yield('scripts')
</body>
</html>
