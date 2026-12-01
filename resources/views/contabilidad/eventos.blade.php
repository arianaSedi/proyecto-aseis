@extends('layouts.sistema')

@section('titulo', 'Costos por evento')

@section('contenido')
    <p class="mb-4 text-sm text-slate-600">Consulta ingresos, costos y excedentes a partir de los asientos vinculados a cada actividad.</p>
    @can('costos.registrar')
        <details class="mb-6 rounded-2xl bg-white p-5 shadow-sm" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer font-semibold">Nuevo evento</summary>
            <form method="POST" action="{{ route('costos.guardar') }}" class="mt-4 grid items-end gap-4 sm:grid-cols-2">
                @csrf
                <x-campo nombre="nombre" etiqueta="Nombre del evento" maxlength="120" required />
                <x-campo nombre="fecha" etiqueta="Fecha del evento" tipo="date" :valor="now()->toDateString()" required />
                <x-campo nombre="descripcion" etiqueta="Descripción" tipo="textarea" />
                <x-boton>Crear evento</x-boton>
            </form>
        </details>
    @endcan
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($eventos as $evento)
            <a href="{{ route('costos.evento', $evento->id) }}" class="rounded-2xl bg-white p-5 shadow-sm hover:underline">
                <span class="block text-xs text-slate-600">{{ $evento->fecha }}</span>
                <span class="block font-semibold">{{ $evento->nombre }}</span>
            </a>
        @empty
            <x-tarjeta>Los eventos que registres aparecerán aquí.</x-tarjeta>
        @endforelse
    </div>
    <div class="mt-4">{{ $eventos->links() }}</div>
    @if ($referencias)
        @php
            $dinero = \App\Support\DineroContable::formato(...);
        @endphp
        <h2 class="section-title">Rendiciones y caja del Bloque B</h2>
        <p class="case-note">Cada fila conserva su fuente. Un mismo evento puede aparecer en más de una fuente.</p>
        <div class="analysis-table">
            <table class="text-sm">
                <thead><tr>
                    <th scope="col" class="text-left">Actividad</th><th scope="col" class="text-left">Fuente</th>
                    <th scope="col">Ingresos brutos</th><th scope="col">Costos</th><th scope="col">Excedente</th>
                    <th scope="col">Movimiento en caja</th>
                </tr></thead>
                <tbody>
                    @foreach ($referencias as $referencia)
                        <tr>
                            <th scope="row" class="text-left">{{ $referencia['nombre'] }}</th>
                            <td class="min-w-48 text-left">
                                {{ $referencia['fuente'] }}
                                @if ($referencia['nota'])<p class="mt-1 text-xs text-slate-600">{{ $referencia['nota'] }}</p>@endif
                            </td>
                            @foreach (['ingresos', 'costos', 'excedente', 'caja'] as $campo)
                                <td>{{ $referencia[$campo] === null ? '—' : $dinero($referencia[$campo]) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
