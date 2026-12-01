@extends('contabilidad.layout')

@section('titulo', 'Estados financieros preliminares')

@section('contabilidad')
    @include('contabilidad.filtros', ['reporte' => 'estados'])
    @php
        $dinero = \App\Support\DineroContable::formato(...);
    @endphp
    <p class="mb-4 text-sm text-slate-600">El cálculo usa los asientos del diario. Las cifras de referencia del Bloque B se consultan en Caja general.</p>
    @if ($hoja->isEmpty())
        <x-tarjeta>Registra la apertura y los movimientos documentados para generar estados al corte.</x-tarjeta>
    @else
        <div class="grid items-start gap-5 xl:grid-cols-2">
            <x-tarjeta titulo="Estado de resultados" :subtitulo="$desde.' al '.$hasta">
                <dl class="divide-y divide-slate-100 text-sm tabular-nums">
                    @foreach (['ingreso' => $ingresos, 'gasto' => $gastos] as $clase => $total)
                        <div class="flex justify-between gap-4 py-2 font-semibold">
                            <dt>{{ $clase === 'ingreso' ? 'Ingresos' : 'Gastos y costos' }}</dt><dd>{{ $dinero($total) }}</dd>
                        </div>
                        @foreach ($hoja->where('clase', $clase)->where('periodo', '!=', 0) as $cuenta)
                            <div class="flex justify-between gap-4 py-2 pl-3">
                                <dt>{{ $cuenta->nombre }}</dt><dd>{{ $dinero($clase === 'ingreso' ? -$cuenta->periodo : $cuenta->periodo) }}</dd>
                            </div>
                        @endforeach
                    @endforeach
                    <div class="flex justify-between gap-4 py-3 font-semibold"><dt>Resultado del periodo</dt><dd>{{ $dinero($resultado) }}</dd></div>
                </dl>
            </x-tarjeta>
            <x-tarjeta titulo="Estado de situación financiera" :subtitulo="'Al '.$hasta">
                <dl class="divide-y divide-slate-100 text-sm tabular-nums">
                    @foreach (['activo' => $activo, 'pasivo' => $pasivo, 'patrimonio' => $patrimonio] as $clase => $total)
                        <div class="flex justify-between gap-4 py-2 font-semibold"><dt>{{ $clases[$clase] }}</dt><dd>{{ $dinero($total) }}</dd></div>
                        @foreach ($hoja->where('clase', $clase)->where('ajustado', '!=', 0) as $cuenta)
                            <div class="flex justify-between gap-4 py-2 pl-3">
                                <dt>{{ $cuenta->nombre }}</dt><dd>{{ $dinero($clase === 'activo' ? $cuenta->ajustado : -$cuenta->ajustado) }}</dd>
                            </div>
                        @endforeach
                        @if ($clase === 'patrimonio')
                            <div class="flex justify-between gap-4 py-2 pl-3"><dt>Resultado de periodos anteriores</dt><dd>{{ $dinero($resultadoAnterior) }}</dd></div>
                            <div class="flex justify-between gap-4 py-2 pl-3"><dt>Resultado del periodo</dt><dd>{{ $dinero($resultado) }}</dd></div>
                        @endif
                    @endforeach
                    <div class="flex justify-between gap-4 py-3 font-semibold"><dt>Pasivo más patrimonio</dt><dd>{{ $dinero($pasivo + $patrimonio) }}</dd></div>
                </dl>
            </x-tarjeta>
        </div>
    @endif
@endsection
