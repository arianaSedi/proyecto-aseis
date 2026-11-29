@extends('layouts.sistema')
@section('titulo', 'Después de impuestos')
@section('contenido')
    <h2 class="section-title">Flujo después de impuestos</h2>
    <p class="case-note">{{ $fuenteImpuesto }}</p>
    <form class="analysis-form">
        @include('components.selector-cotizacion')
        <label>Método de depreciación<select name="metodo"><option value="linea_recta" @selected($metodo === 'linea_recta')>Línea recta</option><option value="suma_digitos" @selected($metodo === 'suma_digitos')>Suma de dígitos</option></select></label>
        <label>Impuesto (%)<input type="number" name="impuesto" min="0" max="100" step="any" required value="{{ $tasaImpuesto * 100 }}"></label>
        <label>TMAR (%)<input type="number" name="tmar" min="0" max="1000" step="any" required value="{{ $tmar * 100 }}"></label>
        <x-boton>Calcular</x-boton>
    </form>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-indicador titulo="VPN antes de impuestos" :valor="'$'.number_format($indicadoresAntes['vpn'], 2)" />
        <x-indicador titulo="VPN después de impuestos" :valor="'$'.number_format($indicadores['vpn'], 2)" />
    </div>
    <h2 class="section-title">Flujo anual en dólares</h2>
    <div class="analysis-table"><table><thead><tr><th>Año</th><th>Ingresos</th><th>Egresos</th><th>Depreciación</th><th>Impuesto</th><th>Flujo neto</th></tr></thead><tbody>
        @foreach($tabla as $fila)
            <tr><th>{{ $fila['anio'] }}</th>@foreach(['ingresos','egresos','depreciacion','impuesto','fne'] as $campo)<td>{{ number_format($fila[$campo], 2) }}</td>@endforeach</tr>
        @endforeach
    </tbody></table></div>
@endsection
