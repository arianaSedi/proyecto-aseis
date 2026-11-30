@extends('layouts.sistema')

@section('titulo', $modulo === 'impuestos' ? 'Después de impuestos' : 'Reemplazo')

@section('contenido')
    <form method="GET" action="{{ url()->current() }}" class="mb-6 grid gap-4 rounded-2xl bg-white p-5 shadow sm:grid-cols-3">
        <label class="block text-sm">Cotización
            <select name="cotizacion" class="block w-full rounded border p-2">
                @foreach ($cotizaciones as $oferta)
                    <option value="{{ $oferta->codigo }}" @selected($seleccionada->codigo === $oferta->codigo)>
                        {{ $oferta->alternativa }} · {{ $oferta->codigo }} · {{ $oferta->proveedor }}
                    </option>
                @endforeach
            </select>
        </label>
        <x-campo nombre="tmar" etiqueta="TMAR anual (%)" tipo="number" paso="0.0001" :max="$modulo === 'impuestos' ? 1000 : 100"
                 :valor="request('tmar')" placeholder="10 (predeterminada)" />
        @if ($modulo === 'impuestos')
            <x-campo nombre="impuesto" etiqueta="Impuesto (%)" tipo="number" paso="0.0001" max="100"
                     :valor="request('impuesto')" placeholder="0 (predeterminado)" />
            <label class="block text-sm">Método de depreciación
                <select name="metodo" class="block w-full rounded border p-2">
                    <option value="linea_recta" @selected($metodo === 'linea_recta')>Línea recta</option>
                    <option value="suma_digitos" @selected($metodo === 'suma_digitos')>Suma de dígitos</option>
                </select>
            </label>
        @else
            <x-campo nombre="costo_mantenimiento" etiqueta="Mantenimiento inicial ($/año)" tipo="number" paso="0.01"
                     max="999999999999.99" :valor="request('costo_mantenimiento')" placeholder="Costo anual de la alternativa" />
            <x-campo nombre="incremento_mantenimiento" etiqueta="Incremento anual del mantenimiento (%)" tipo="number" paso="0.0001"
                     max="100" :valor="request('incremento_mantenimiento')" placeholder="20 (predeterminado)" />
            <x-campo nombre="perdida_valor" etiqueta="Pérdida de valor anual (%)" tipo="number" paso="0.0001"
                     max="100" :valor="request('perdida_valor')" placeholder="30 (predeterminada)" />
        @endif
        <div class="self-end"><x-boton>Calcular</x-boton></div>
    </form>

    <x-tarjeta :titulo="'Alternativa '.$seleccionada->alternativa.' · Cotización '.$seleccionada->codigo">
        <p>{{ $seleccionada->proveedor }} · {{ $seleccionada->fuente }} · {{ $seleccionada->condicion }}</p>
        <p>Inversión de ${{ number_format($seleccionada->inversion, 2) }} durante {{ $seleccionada->vida_util }} años.</p>
        <p>{{ $supuestos }}</p>
        @if ($modulo === 'impuestos')
            <p>TMAR {{ round($tmar * 100, 4) }} % ({{ $fuenteTmar }}). Impuesto {{ round($tasaImpuesto * 100, 4) }} % ({{ $fuenteImpuesto }}).</p>
            <p>Ingresos anuales ${{ number_format($seleccionada->ingresos_anuales, 2) }}, costos anuales ${{ number_format($seleccionada->costos_anuales, 2) }} y salvamento ${{ number_format($seleccionada->salvamento, 2) }}.</p>
            <p>VPN antes de impuestos ${{ number_format($indicadoresAntes['vpn'], 2) }}. VPN después de impuestos ${{ number_format($indicadores['vpn'], 2) }}.</p>
            <p>TIR {{ $indicadores['tir'] === null ? 'indeterminada' : number_format($indicadores['tir'] * 100, 2).' %' }}. CAUE ${{ number_format($indicadores['caue'], 2) }}.</p>
        @else
            <p>TMAR {{ round($tmar * 100, 4) }} % ({{ $origenParametros['tmar'] }}).
                Mantenimiento inicial ${{ number_format($mantenimiento, 2) }} ({{ $origenParametros['mantenimiento'] }}),
                incremento {{ round($incremento * 100, 4) }} % ({{ $origenParametros['incremento'] }}) y
                pérdida de valor {{ round($perdidaValor * 100, 4) }} % ({{ $origenParametros['perdidaValor'] }}).</p>
            <p>Vida económica estimada de {{ $vidaEconomica }} años con un CAUE mínimo de ${{ number_format($caueMinimo, 2) }}.</p>
        @endif
    </x-tarjeta>

    @php
        $columnas = $modulo === 'impuestos'
            ? ['depreciacion' => 'Depreciación', 'impuesto' => 'Impuesto', 'fne' => 'Flujo neto', 'valor_presente' => 'Valor presente']
            : ['mantenimiento' => 'Mantenimiento', 'valor_mercado' => 'Valor de mercado', 'vp_costos' => 'Costo presente', 'caue' => 'CAUE'];
    @endphp
    <x-tarjeta titulo="Resultados por año ($)" class="mt-6 overflow-x-auto">
        <table class="w-full text-right text-sm">
            <thead><tr><th>Año</th>@foreach ($columnas as $titulo)<th>{{ $titulo }}</th>@endforeach</tr></thead>
            <tbody>
                @foreach ($tabla as $fila)
                    <tr class="border-t"><td>{{ $fila['anio'] }}</td>
                        @foreach ($columnas as $clave => $titulo)<td>{{ number_format($fila[$clave], 2) }}</td>@endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        <a class="underline" href="{{ request()->fullUrlWithQuery(['json' => 1]) }}">Consultar todos los cálculos en JSON</a>
    </x-tarjeta>
@endsection
