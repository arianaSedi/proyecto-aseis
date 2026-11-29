@extends('layouts.sistema')
@section('titulo', $titulo)
@section('contenido')
    <x-tarjeta titulo="Aún no hay cotizaciones">
        <p class="mb-4 text-slate-600">Añade una cotización a una alternativa para calcular sus resultados.</p>
        <x-boton :href="route('alternativas.index')">Ver alternativas</x-boton>
    </x-tarjeta>
@endsection
