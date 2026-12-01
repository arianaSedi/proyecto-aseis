@extends('contabilidad.layout')

@section('titulo', 'Caja general')

@section('contabilidad')
    @php
        $dinero = \App\Support\DineroContable::formato(...);
    @endphp
    @if (! $fuente)
        <x-tarjeta>El registro de referencia del Bloque B está pendiente de cargar.</x-tarjeta>
    @else
        <h2 class="text-xl font-semibold">Registro de fondos al {{ $fuente->corte }}</h2>
        <p class="case-note mt-1">Transcripción de la hoja AC del Bloque B. Vincula cada movimiento con su asiento cuando el tratamiento y la evidencia estén confirmados.</p>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-indicador titulo="Fondos de apertura" :valor="$dinero($datos['saldo_inicial'])" />
            <x-indicador titulo="Entradas registradas" :valor="$dinero($entradas)" />
            <x-indicador titulo="Salidas registradas" :valor="$dinero($salidas)" />
            <x-indicador titulo="Saldo de caja general" :valor="$dinero($datos['saldo_inicial'] + $entradas - $salidas)" nota="Corte preliminar" />
        </div>
        <h2 class="section-title">Movimientos de caja</h2>
        <p class="case-note">{{ $movimientos->whereNotNull('asiento_id')->count() }} de {{ $movimientos->count() }} vinculados al diario.</p>
        <div class="analysis-table">
            <table class="text-sm">
                <thead><tr>
                    <th scope="col" class="text-left">Celda AC</th>
                    <th scope="col" class="text-left">Fecha</th>
                    <th scope="col" class="text-left">Concepto original</th>
                    <th scope="col">Entrada</th>
                    <th scope="col">Salida</th>
                    <th scope="col" class="text-left">Conciliación</th>
                </tr></thead>
                <tbody>
                    @foreach ($movimientos as $movimiento)
                        <tr id="caja-{{ $movimiento->id }}">
                            <th scope="row" class="text-left">{{ $movimiento->referencia }}</th>
                            <td class="whitespace-nowrap text-left">{{ $movimiento->fecha }} @if ($movimiento->fecha_aproximada)<span class="block text-xs">Aproximada</span>@endif</td>
                            <td class="text-left">{{ $movimiento->concepto }}</td>
                            <td>{{ $movimiento->centavos > 0 ? $dinero($movimiento->centavos) : '—' }}</td>
                            <td>{{ $movimiento->centavos < 0 ? $dinero(-$movimiento->centavos) : '—' }}</td>
                            <td class="whitespace-nowrap text-left">
                                @if ($movimiento->asiento_id)
                                    <a class="text-petroleo-700 underline" href="{{ route('contabilidad.asiento', $movimiento->asiento_id) }}">Asiento #{{ $movimiento->asiento_id }}</a>
                                @else
                                    @can('contabilidad.registrar')
                                        <a class="text-petroleo-700 underline" href="{{ route('contabilidad.crear', ['movimiento' => $movimiento->id]) }}">Conciliar</a>
                                    @else
                                        Pendiente
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <h2 class="section-title">Inventario de referencia</h2>
        <div class="analysis-table">
            <table class="text-left text-sm">
                <thead><tr>
                    <th scope="col">Prenda o bien</th><th scope="col">Estado informado</th>
                    <th scope="col" class="text-right">Valor de referencia</th><th scope="col">Observación</th>
                </tr></thead>
                <tbody>
                    @foreach ($datos['inventario'] as $bien)
                        <tr>
                            <th scope="row">{{ $bien['bien'] }}</th><td>{{ $bien['estado'] }}</td>
                            <td class="text-right">{{ $bien['valor'] === null ? 'Pendiente' : $dinero($bien['valor']) }}</td>
                            <td>{{ $bien['observacion'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <h2 class="section-title">Pendientes del corte</h2>
        <x-tarjeta>
            <ul class="list-disc space-y-2 pl-5 text-sm text-slate-700">
                @foreach ($datos['notas'] as $nota)<li>{{ $nota }}</li>@endforeach
            </ul>
        </x-tarjeta>
    @endif
@endsection
