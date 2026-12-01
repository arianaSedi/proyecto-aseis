<form method="POST" action="{{ $cotizacion ? route('cotizaciones.update', $cotizacion) : route('alternativas.cotizaciones.store', $alternativa) }}" enctype="multipart/form-data"
      class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
    @csrf
    @if ($cotizacion)
        @method('PUT')
    @endif
    <x-campo nombre="codigo" required maxlength="20" :valor="$cotizacion?->codigo" etiqueta="Código" />
    <x-campo nombre="proveedor" required maxlength="255" :valor="$cotizacion?->proveedor" etiqueta="Proveedor" />
    <x-campo nombre="monto" :valor="$cotizacion?->monto" etiqueta="Inversión ($)" tipo="number" paso="0.01" required min="0.01" max="999999999999.99" />
    <x-campo nombre="descripcion" required :valor="$cotizacion?->descripcion" etiqueta="Equipo o descripción" class="sm:col-span-2 lg:col-span-3" />

    <label class="block text-sm">
        <span class="mb-1 block text-slate-600">Tipo de fuente</span>
            <select name="tipo_fuente" class="w-full rounded-xl border border-fondo-300 bg-white px-3 py-2 focus:border-petroleo-500 focus:ring-2 focus:ring-petroleo-100 focus:outline-none">
            @foreach (\App\Models\Cotizacion::TIPOS_FUENTE as $clave => $nombre)
                <option value="{{ $clave }}" @selected(old('tipo_fuente', $cotizacion?->tipo_fuente) === $clave)>{{ $nombre }}</option>
            @endforeach
        </select>
    </label>
    <x-campo nombre="fecha" :valor="$cotizacion?->fecha?->format('Y-m-d')" etiqueta="Fecha" tipo="date" />
    <label class="block text-sm">
        <span class="mb-1 block text-slate-600">Evidencia (PDF, JPG, PNG o WebP, hasta 10 MB)</span>
        @if ($cotizacion?->archivo)
            <span class="mb-1 block text-xs text-slate-600">La evidencia actual se conserva si dejas este campo vacío.</span>
        @endif
            <input type="file" name="archivo" accept=".pdf,.jpg,.jpeg,.png,.webp" class="campo-archivo">
    </label>
    <x-campo nombre="condicion" :valor="$cotizacion?->condicion" etiqueta="Condiciones u observaciones" class="sm:col-span-2 lg:col-span-3"
             ayuda="Ejemplo: confirmar garantía y vigencia del precio" />

    <div class="sm:col-span-2 lg:col-span-3">
        <x-boton>Guardar cotización</x-boton>
    </div>
</form>
