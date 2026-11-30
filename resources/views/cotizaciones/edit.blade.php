@extends('layouts.sistema')

@section('titulo', 'Editar cotización ' . $cotizacion->codigo)

@section('contenido')
    <x-tarjeta titulo="Datos de la cotización">
        @include('cotizaciones.form')
    </x-tarjeta>
    <x-boton class="mt-4" variante="secundario" :href="\App\Support\NavegacionEconomica::volverAAlternativas($cotizacion->alternativa_id)">Volver</x-boton>
@endsection
