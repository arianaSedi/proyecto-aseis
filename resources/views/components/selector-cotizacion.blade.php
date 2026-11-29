<label>Cotización<select name="cotizacion">
    @foreach ($cotizaciones as $cotizacion)
        <option value="{{ $cotizacion->codigo }}" @selected($cotizacion->codigo === $seleccionada->codigo)>{{ $cotizacion->codigo }} · {{ $cotizacion->nombre }}</option>
    @endforeach
</select></label>
