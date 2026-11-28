@extends('admin.layout')
@section('titulo', 'Crear cuenta')
@section('panel')
    <x-tarjeta class="max-w-xl">
        <form method="POST" action="{{ route('panel.guardar') }}" class="space-y-4">
            @csrf
            <x-campo nombre="name" etiqueta="Nombre" maxlength="255" autocomplete="name" required />
            <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" maxlength="255" autocomplete="off" required />
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="new-password" required />
            <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña" tipo="password" autocomplete="new-password" required />
            <p class="text-sm text-slate-600">La cuenta se creará sin roles. Puedes asignarlos después desde su ficha si tienes permiso.</p>
            <x-boton>Crear cuenta</x-boton>
        </form>
    </x-tarjeta>
@endsection
