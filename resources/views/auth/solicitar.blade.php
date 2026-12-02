@extends('auth.layout')
@section('titulo', 'Recuperar contraseña')
@section('acceso')
    <h2 class="text-3xl font-bold text-noche-900">Recuperar contraseña</h2>
    <p class="mt-2 text-slate-600">Escribe el correo de tu cuenta de ASEIS para solicitar un enlace.</p>
    <div class="login-tarjeta mt-8">
        @if (session('estado'))
            <p role="status" class="mb-4 text-sm text-petroleo-700">{{ session('estado') }}</p>
        @endif
        <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
            @csrf
            <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" maxlength="255" autocomplete="email" required autofocus />
            <button type="submit" class="login-boton">Solicitar enlace</button>
        </form>
    </div>
    <a href="{{ route('login') }}" class="mt-6 block text-center text-sm text-petroleo-700 hover:underline">Volver al inicio de sesión</a>
@endsection
