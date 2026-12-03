@extends('auth.layout')
@section('titulo', 'Iniciar sesión')
@section('acceso')
    <p class="text-sm font-semibold tracking-wider text-petroleo-600 uppercase">Bienvenida y bienvenido</p>
    <h2 class="mt-2 text-3xl font-bold tracking-tight text-noche-900">Iniciar sesión</h2>
    <p class="mt-2 text-slate-600">Ingresa con la cuenta que te asignó la administración de ASEIS.</p>

    <div class="login-tarjeta mt-8">
        @if (session('estado'))
            <p role="status" class="mb-4 text-sm text-petroleo-700">{{ session('estado') }}</p>
        @endif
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
        <a href="{{ route('password.request') }}" class="mt-4 block text-center text-sm font-medium text-petroleo-700 hover:underline">Olvidé mi contraseña</a>
    </div>

    <p class="mt-6 text-center text-sm text-slate-500">
        ¿No tienes cuenta? Solicítala a la persona que administra ASEIS.
    </p>
    <p class="mt-2 text-center text-sm">
        <a href="{{ route('inicio') }}" class="font-medium text-petroleo-600 hover:underline">Volver a la portada</a>
    </p>
@endsection

@section('scripts')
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
@endsection
