@extends('layouts.sistema')

@section('titulo', 'Iniciar sesión')

@section('contenido')
    <x-tarjeta class="mx-auto mt-4 max-w-md">
        <form method="POST" action="{{ route('login.store') }}" class="space-y-5">
            @csrf
            <p class="text-sm text-slate-600">Ingresa con la cuenta que te asignó la administración de ASEIS.</p>
            @isset($espera)
                <p role="alert" class="rounded-xl bg-mostaza-100 px-4 py-3 text-sm text-noche-900">{{ $espera }}</p>
            @endisset
            <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" :valor="$correo ?? null"
                     autocomplete="username" maxlength="255" required autofocus />
            <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="current-password" required />
            <x-boton class="w-full">Iniciar sesión</x-boton>
        </form>
    </x-tarjeta>
@endsection
