@extends('layouts.sistema')

@section('contenido')
    <nav aria-label="Registro contable" class="mb-6 flex flex-wrap gap-2">
        <x-boton variante="secundario" :href="route('contabilidad.index')">Diario</x-boton>
        <x-boton variante="secundario" :href="route('contabilidad.catalogo')">Catálogo</x-boton>
        <x-boton variante="secundario" :href="route('contabilidad.caja')">Caja general</x-boton>
        <x-boton variante="secundario" :href="route('contabilidad.cierres')">Cierres mensuales</x-boton>
        <x-boton variante="secundario" :href="route('contabilidad.reporte', 'mayor')">Mayor y cuentas T</x-boton>
        <x-boton variante="secundario" :href="route('contabilidad.reporte', 'hoja')">Hoja de trabajo</x-boton>
        <x-boton variante="secundario" :href="route('contabilidad.reporte', 'estados')">Estados</x-boton>
    </nav>
    @yield('contabilidad')
@endsection
