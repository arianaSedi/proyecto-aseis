@extends('layouts.sistema')

@section('titulo', 'Costos por evento')

@section('contenido')
    @php
        $dinero = \App\Support\DineroContable::formato(...);
    @endphp
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <x-boton variante="secundario" :href="route('costos.index')">Todos los eventos</x-boton>
        @if (Gate::check(['contabilidad.ver', 'contabilidad.registrar']))
            <x-boton :href="route('contabilidad.crear', ['evento' => $evento->id])">Registrar asiento del evento</x-boton>
        @endif
    </div>
    <x-tarjeta :titulo="$evento->nombre" :subtitulo="$evento->fecha">
        @if ($evento->descripcion)<p class="text-sm">{{ $evento->descripcion }}</p>@endif
        <form method="GET" action="{{ route('costos.evento', $evento->id) }}" class="mt-3 flex flex-wrap items-end gap-3">
            <x-campo nombre="hasta" etiqueta="Corte" tipo="date" :valor="$hasta" required />
            <x-boton>Consultar corte</x-boton>
        </form>
    </x-tarjeta>
    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        <x-indicador titulo="Ingresos registrados" :valor="$dinero($ingresos)" />
        <x-indicador titulo="Gastos y costos registrados" :valor="$dinero($costos)" />
        <x-indicador titulo="Resultado del evento" :valor="$dinero($ingresos - $costos)" />
    </div>
    <h2 class="section-title">Detalle por cuenta</h2>
    <div class="analysis-table">
        <table class="text-sm">
            <thead><tr><th scope="col" class="text-left">Cuenta</th><th scope="col" class="text-left">Clase</th><th scope="col">Importe neto</th></tr></thead>
            <tbody>
                @forelse ($cuentas as $cuenta)
                    <tr>
                        <th scope="row" class="text-left">{{ $cuenta->codigo }} · {{ $cuenta->nombre }}</th>
                        <td class="text-left">{{ $cuenta->clase === 'ingreso' ? 'Ingreso' : 'Gasto o costo' }}</td>
                        <td>{{ $dinero($cuenta->clase === 'ingreso' ? -$cuenta->neto : $cuenta->neto) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-left text-slate-600">El evento aún no tiene ingresos ni costos contabilizados al corte.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
