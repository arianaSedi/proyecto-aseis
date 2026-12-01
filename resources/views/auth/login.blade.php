<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión · ASEIS</title>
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

                <p class="text-sm font-semibold tracking-wider text-petroleo-600 uppercase">Bienvenida y bienvenido</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight text-noche-900">Iniciar sesión</h2>
                <p class="mt-2 text-slate-600">Ingresa con la cuenta que te asignó la administración de ASEIS.</p>

                <div class="login-tarjeta mt-8">
                    @isset($espera)
                        <div role="alert" class="mb-5 flex gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                            <x-icono nombre="alerta" class="mt-0.5 h-5 w-5 text-amber-600" />
                            <span>{{ $espera }}</span>
                        </div>
                    @endisset

                    <form method="POST" action="{{ route('login.store') }}" class="space-y-5" novalidate>
                        @csrf

                        <div>
                            <label for="email" class="mb-1.5 block text-sm font-medium text-noche-800">Correo electrónico</label>
                            <div class="login-campo @error('email') login-campo-error @enderror">
                                <x-icono nombre="correo" class="h-5 w-5 text-slate-400" />
                                <input id="email" type="email" name="email" value="{{ old('email', $correo ?? null) }}"
                                       autocomplete="username" maxlength="255" required autofocus
                                       placeholder="nombre@correo.com"
                                       @error('email') aria-invalid="true" aria-describedby="error-email" @enderror>
                            </div>
                            @error('email')
                                <p id="error-email" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-sm font-medium text-noche-800">Contraseña</label>
                            <div class="login-campo @error('password') login-campo-error @enderror">
                                <x-icono nombre="candado" class="h-5 w-5 text-slate-400" />
                                <input id="password" type="password" name="password" autocomplete="current-password" required
                                       placeholder="••••••••"
                                       @error('password') aria-invalid="true" aria-describedby="error-password" @enderror>
                                <button type="button" id="verContrasena" class="login-ver" aria-label="Mostrar contraseña" aria-pressed="false">
                                    <x-icono nombre="ojo" class="h-5 w-5" />
                                </button>
                            </div>
                            @error('password')
                                <p id="error-password" class="mt-1.5 text-sm text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <button type="submit" class="login-boton">
                            Iniciar sesión
                            <x-icono nombre="flecha" class="h-5 w-5" />
                        </button>
                    </form>
                </div>

                <p class="mt-6 text-center text-sm text-slate-500">
                    ¿No tienes cuenta? Solicítala a la persona que administra ASEIS.
                </p>
                <p class="mt-2 text-center text-sm">
                    <a href="{{ route('inicio') }}" class="font-medium text-petroleo-600 hover:underline">Volver a la portada</a>
                </p>
            </div>
        </main>
    </div>

    <script>
        // Mostrar u ocultar la contraseña
        (function () {
            const boton = document.getElementById('verContrasena');
            const campo = document.getElementById('password');
            boton.addEventListener('click', () => {
                const mostrar = campo.type === 'password';
                campo.type = mostrar ? 'text' : 'password';
                boton.setAttribute('aria-pressed', String(mostrar));
                boton.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
            });
        })();
    </script>
</body>
</html>