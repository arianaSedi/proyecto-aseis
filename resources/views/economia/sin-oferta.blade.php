@extends('layouts.sistema')

@section('titulo', $titulo ?? 'Selección de cotización')

@section('contenido')
    <x-tarjeta>
        <p>{{ $mensaje }}</p>
        <x-boton :href="url()->current()" variante="secundario" class="mt-4">Volver al módulo</x-boton>
    </x-tarjeta>
@endsection
