@extends('contabilidad.layout')

@section('titulo', 'Libro mayor y cuentas T')

@section('contabilidad')
    @include('contabilidad.filtros', ['reporte' => 'mayor'])
    @php
        $dinero = \App\Support\DineroContable::formato(...);
    @endphp
    <x-tarjeta :titulo="$cuenta->codigo.' · '.$cuenta->nombre">
        @php
            $inicial = (int) ($saldo->inicial ?? 0);
            $final = $saldo->ajustado ?? 0;
            $textoSaldo = fn ($importe) => $dinero(abs($importe)).($importe < 0 ? ' (acreedor)' : ($importe > 0 ? ' (deudor)' : ''));
        @endphp
        <div class="mb-4 flex flex-wrap gap-x-8 gap-y-2 text-sm">
            <p>Saldo inicial <strong>{{ $textoSaldo($inicial) }}</strong></p>
            <p>Saldo al corte <strong>{{ $textoSaldo($final) }}</strong></p>
        </div>
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach (['D' => 'Debe', 'H' => 'Haber'] as $lado => $titulo)
                @php
                    $ladoPartidas = $partidas->where('lado', $lado);
                @endphp
                <div class="analysis-table">
                    <table class="text-sm">
                        <thead><tr><th scope="col" class="text-left">Fecha y asiento</th><th scope="col">{{ $titulo }}</th></tr></thead>
                        <tbody>
                            @forelse ($ladoPartidas as $partida)
                                <tr>
                                    <td class="text-left">
                                        <a class="text-petroleo-700 underline" href="{{ route('contabilidad.asiento', $partida->id) }}">
                                            {{ $partida->fecha }} · #{{ $partida->id }} {{ $partida->concepto }}
                                        </a>
                                    </td>
                                    <td>{{ $dinero($partida->centavos) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="2" class="text-left text-slate-600">Sin partidas en el periodo.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot><tr class="font-semibold">
                            <th scope="row" class="text-left">Movimientos del periodo</th>
                            <td>{{ $dinero($ladoPartidas->sum('centavos')) }}</td>
                        </tr></tfoot>
                    </table>
                </div>
            @endforeach
        </div>
    </x-tarjeta>
@endsection
