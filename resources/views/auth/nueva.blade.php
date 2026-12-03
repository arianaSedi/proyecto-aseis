@extends('auth.layout')
@section('titulo', 'Definir una contraseña nueva')
@section('acceso')
    <h2 class="text-3xl font-bold text-noche-900">Definir una contraseña nueva</h2>
    <p class="mt-2 text-slate-600">Cuenta de ASEIS · {{ $email }}</p>
    <form method="POST" action="{{ route('password.update', [], false) }}" class="login-tarjeta mt-8 space-y-5">
        @csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <input type="hidden" name="token" value="{{ $token }}">
        <x-campo nombre="password" etiqueta="Nueva contraseña" tipo="password" autocomplete="new-password" required autofocus />
        <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña" tipo="password" autocomplete="new-password" required />
        <button type="submit" class="login-boton">Guardar contraseña</button>
    </form>
    <a href="{{ route('login') }}" class="mt-6 block text-center text-sm text-petroleo-700 hover:underline">Volver al inicio de sesión</a>
@endsection
