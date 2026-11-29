@extends('layouts.sistema')
@section('titulo', 'Reemplazo')
@section('contenido')
    <h2 class="section-title">Vida económica del equipo</h2>
    <p class="case-note">{{ $fuenteDatos }}</p>
    <form class="analysis-form">
        @include('components.selector-cotizacion')
        <label>TMAR (%)<input type="number" name="tmar" min="0" max="100" step="any" required value="{{ $tmar * 100 }}"></label>
        <label>Mantenimiento inicial ($)<input type="number" name="costo_mantenimiento" min="0" step="any" required value="{{ $mantenimiento }}"></label>
        <label>Incremento anual (%)<input type="number" name="incremento_mantenimiento" min="0" max="100" step="any" required value="{{ $incremento * 100 }}"></label>
        <label>Pérdida anual de valor (%)<input type="number" name="perdida_valor" min="0" max="100" step="any" required value="{{ $perdidaValor * 100 }}"></label>
        <x-boton>Calcular</x-boton>
    </form>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-indicador titulo="Año óptimo de reemplazo" :valor="$vidaEconomica" />
        <x-indicador titulo="Costo anual equivalente mínimo" :valor="'$'.number_format($caueMinimo, 2)" />
    </div>
    <h2 class="section-title">Costos por año en dólares</h2>
    <div class="analysis-table"><table><thead><tr><th>Año</th><th>Mantenimiento</th><th>Valor de mercado</th><th>Valor presente de costos</th><th>CAUE</th></tr></thead><tbody>
        @foreach($tabla as $fila)
            <tr><th>{{ $fila['anio'] }}</th>@foreach(['mantenimiento','valor_mercado','vp_costos','caue'] as $campo)<td>{{ number_format($fila[$campo], 2) }}</td>@endforeach</tr>
        @endforeach
    </tbody></table></div>
@endsection
