@extends('contabilidad.layout')

@section('titulo', 'Hoja de trabajo')

@section('contabilidad')
    @include('contabilidad.filtros', ['reporte' => 'hoja'])
    @php
        $dinero = \App\Support\DineroContable::formato(...);
        $pares = fn ($columna) => [
            $hoja->sum(fn ($cuenta) => max(0, $cuenta->$columna)),
            $hoja->sum(fn ($cuenta) => max(0, -$cuenta->$columna)),
        ];
    @endphp
    <div class="analysis-table">
        <table class="min-w-[980px] text-sm">
            <thead>
                <tr>
                    <th scope="col" rowspan="2" class="text-left">Cuenta</th>
                    <th scope="colgroup" colspan="2">Saldo inicial</th>
                    <th scope="colgroup" colspan="2">Comprobación sin ajustes</th>
                    <th scope="colgroup" colspan="2">Ajustes del periodo</th>
                    <th scope="colgroup" colspan="2">Comprobación ajustada</th>
                </tr>
                <tr>
                    @for ($par = 0; $par < 4; $par++)
                        <th scope="col">Debe</th><th scope="col">Haber</th>
                    @endfor
                </tr>
            </thead>
            <tbody>
                @forelse ($hoja as $cuenta)
                    <tr>
                        <th scope="row" class="text-left">
                            <a class="text-petroleo-700 underline" href="{{ route('contabilidad.reporte', ['reporte' => 'mayor', 'cuenta' => $cuenta->id, 'desde' => $desde, 'hasta' => $hasta]) }}">
                                {{ $cuenta->codigo }} · {{ $cuenta->nombre }}
                            </a>
                        </th>
                        <td>{{ $dinero(max(0, $cuenta->inicial)) }}</td><td>{{ $dinero(max(0, -$cuenta->inicial)) }}</td>
                        <td>{{ $dinero(max(0, $cuenta->sin_ajustes)) }}</td><td>{{ $dinero(max(0, -$cuenta->sin_ajustes)) }}</td>
                        <td>{{ $dinero($cuenta->ajuste_debe) }}</td><td>{{ $dinero($cuenta->ajuste_haber) }}</td>
                        <td>{{ $dinero(max(0, $cuenta->ajustado)) }}</td><td>{{ $dinero(max(0, -$cuenta->ajustado)) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-left text-slate-600">Sin asientos contabilizados al corte seleccionado.</td></tr>
                @endforelse
            </tbody>
            <tfoot><tr class="font-semibold">
                <th scope="row" class="text-left">Totales</th>
                @foreach ([...$pares('inicial'), ...$pares('sin_ajustes'), $hoja->sum('ajuste_debe'), $hoja->sum('ajuste_haber'), ...$pares('ajustado')] as $total)
                    <td>{{ $dinero($total) }}</td>
                @endforeach
            </tr></tfoot>
        </table>
    </div>
@endsection
