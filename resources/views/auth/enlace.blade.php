@extends('auth.layout')
@section('titulo', 'Restablecer contraseña')
@section('acceso')
    <h2 class="text-3xl font-bold text-noche-900">Restablecer contraseña</h2>
    <div class="login-tarjeta mt-8">
        <p id="estado-enlace" role="status">Para continuar, abre el enlace completo que recibiste por correo.</p>
        <noscript><p>Activa JavaScript y vuelve a abrir el enlace para comprobarlo.</p></noscript>
        <a href="{{ route('password.request') }}" class="mt-4 block text-petroleo-700 hover:underline">Solicitar otro enlace</a>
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
