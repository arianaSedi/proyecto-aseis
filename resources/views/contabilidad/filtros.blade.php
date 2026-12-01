<form method="GET" action="{{ route('contabilidad.reporte', $reporte) }}" class="analysis-form">
    <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$desde" required />
    <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$hasta" required />
    @if ($reporte === 'mayor')
        <label class="min-w-0">Cuenta
            <select name="cuenta">
                @foreach ($cuentas as $opcion)
                    <option value="{{ $opcion->id }}" @selected($opcion->id === $cuenta->id)>{{ $opcion->codigo }} · {{ $opcion->nombre }}</option>
                @endforeach
            </select>
        </label>
    @endif
    <x-boton>Consultar periodo</x-boton>
</form>
