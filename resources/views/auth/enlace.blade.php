@extends('auth.layout')
@section('titulo', 'Restablecer contraseña')
@section('acceso')
    <h2 class="text-3xl font-bold text-noche-900">Restablecer contraseña</h2>
    <div class="login-tarjeta mt-8">
        <p id="estado-enlace" role="status" class="mb-4 text-sm text-slate-600">Introduce el código de ocho dígitos que recibiste por correo y elige una contraseña nueva.</p>
        <form action="{{ route('password.update', [], false) }}" method="POST" class="space-y-5">
            @csrf
            <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" maxlength="255" autocomplete="email" required autofocus />
            <x-campo nombre="token" etiqueta="Código de recuperación" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{8}" maxlength="8" required />
            <x-campo nombre="password" etiqueta="Nueva contraseña" tipo="password" autocomplete="new-password" required />
            <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña" tipo="password" autocomplete="new-password" required />
            <button type="submit" class="login-boton">Guardar contraseña</button>
        </form>
        <a href="{{ route('password.request') }}" class="mt-4 block text-petroleo-700 hover:underline">Solicitar otro código</a>
        <form id="comprobar-enlace" action="{{ route('password.open', [], false) }}" method="POST" hidden>
            @csrf
            <input type="hidden" name="email">
            <input type="hidden" name="token">
        </form>
    </div>
@endsection
@section('scripts')
    <script>
        const enlace = new URLSearchParams(window.location.hash.slice(1));
        if (window.location.hash) {
            history.replaceState(null, '', window.location.pathname);
        }
        if (enlace.get('email') && enlace.get('token')) {
            document.getElementById('estado-enlace').textContent = 'Comprobando el enlace…';
            const formulario = document.getElementById('comprobar-enlace');
            formulario.elements.email.value = enlace.get('email');
            formulario.elements.token.value = enlace.get('token');
            formulario.submit();
        }
    </script>
@endsection
