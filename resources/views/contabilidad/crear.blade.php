@extends('contabilidad.layout')

@section('titulo', 'Nuevo asiento')

@section('contabilidad')
    @php
        $borrador = old('partidas');
        $borrador = is_array($borrador) && array_is_list($borrador) && count($borrador) >= 2 && count($borrador) <= 24
            ? array_map(fn ($partida) => is_array($partida) ? array_filter($partida, 'is_scalar') : [], $borrador) : [['lado' => 'D'], ['lado' => 'H']];
        $movimiento = $caja->firstWhere('id', $cajaElegida);
        $fecha = $movimiento && ! $movimiento->fecha_aproximada
            ? $movimiento->fecha : max(now()->toDateString(), $primeraFechaAbierta ?? '');
        $dinero = \App\Support\DineroContable::formato(...);
    @endphp
    <x-tarjeta titulo="Partida doble" subtitulo="Registra importes documentados en dólares. El debe y el haber deben sumar lo mismo.">
        <form method="POST" action="{{ route('contabilidad.guardar') }}" enctype="multipart/form-data" class="space-y-6">
            @csrf
            <input type="hidden" name="clave" value="{{ \Illuminate\Support\Str::isUuid(old('clave')) ? old('clave') : \Illuminate\Support\Str::uuid() }}">
            <div class="grid items-start gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <x-campo nombre="fecha" etiqueta="Fecha contable" tipo="date" :valor="$fecha" :min="$primeraFechaAbierta"
                    :ayuda="$primeraFechaAbierta ? 'El diario admite fechas desde el '.$primeraFechaAbierta.'.' : null" required />
                <label class="text-sm text-slate-600">Tipo de asiento
                    <select name="tipo" class="mt-1 block w-full rounded-xl border border-fondo-300 p-2">
                        @foreach ($tipos as $clave => $tipo)
                            <option value="{{ $clave }}" @selected(old('tipo', 'movimiento') === $clave)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                </label>
                <x-campo nombre="concepto" etiqueta="Concepto" :valor="$movimiento?->concepto" maxlength="255" required />
                <x-campo nombre="referencia" etiqueta="Referencia del comprobante" maxlength="120" />
                <x-campo nombre="responsable" etiqueta="Responsable del movimiento" maxlength="120" />
                <label class="text-sm text-slate-600">Medio de pago
                    <select name="medio" class="mt-1 block w-full rounded-xl border border-fondo-300 p-2">
                        <option value="">Sin identificar</option>
                        @foreach ($medio as $clave => $nombre)
                            <option value="{{ $clave }}" @selected(old('medio') === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                </label>
                @can('costos.ver')
                    <label class="min-w-0 text-sm text-slate-600">Evento
                        <select name="evento_id" class="mt-1 block w-full rounded-xl border border-fondo-300 p-2">
                            <option value="">Sin evento</option>
                            @foreach ($eventos as $evento)
                                <option value="{{ $evento->id }}" @selected((int) old('evento_id', $eventoElegido) === $evento->id)>{{ $evento->fecha }} · {{ $evento->nombre }}</option>
                            @endforeach
                        </select>
                    </label>
                @endcan
                @if ($caja->isNotEmpty())
                    <label class="min-w-0 text-sm text-slate-600">Movimiento de caja para conciliar
                        <select name="caja_id" class="mt-1 block w-full rounded-xl border border-fondo-300 p-2">
                            <option value="">Sin conciliar</option>
                            @foreach ($caja as $registro)
                                <option value="{{ $registro->id }}" @selected((int) old('caja_id', $cajaElegida) === $registro->id)>{{ $registro->referencia }} · {{ $dinero($registro->centavos) }} · {{ $registro->concepto }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <label class="min-w-0 text-sm text-slate-600">Evidencia privada
                    <input type="file" name="evidencia" accept=".pdf,.jpg,.jpeg,.png,.webp" class="mt-1 block w-full rounded-xl border border-fondo-300 p-2">
                    <span class="mt-1 block text-xs">PDF o imagen de hasta 10 MB.</span>
                </label>
            </div>
            <div class="space-y-3" id="partidasContables">
                @foreach ($borrador as $indice => $partida)
                    @include('contabilidad.partida')
                @endforeach
            </div>
            <template id="plantillaPartida">
                @include('contabilidad.partida', ['indice' => '__indice__', 'partida' => []])
            </template>
            <div class="flex flex-wrap items-center gap-3">
                <button type="button" id="agregarPartida" class="rounded-xl bg-fondo-100 px-4 py-2 text-sm font-semibold text-noche-900">Agregar partida</button>
                <output id="totalesContables" aria-live="polite" class="text-sm font-semibold tabular-nums"></output>
            </div>
            <x-boton>Registrar asiento</x-boton>
        </form>
    </x-tarjeta>
@endsection

@push('scripts')
    <script>
        (() => {
            const partidas = document.getElementById('partidasContables');
            const plantilla = document.getElementById('plantillaPartida');
            const agregar = document.getElementById('agregarPartida');
            const totales = document.getElementById('totalesContables');
            const moneda = new Intl.NumberFormat('es-SV', { style: 'currency', currency: 'USD' });

            function actualizar() {
                const filas = [...partidas.querySelectorAll('[data-partida]')];
                const montos = { D: 0, H: 0 };
                filas.forEach((fila, indice) => {
                    fila.querySelectorAll('[data-campo]').forEach(campo => {
                        campo.name = campo.name.replace(/\[[^\]]+\]/, '[' + indice + ']');
                    });
                    fila.querySelector('[data-quitar]').disabled = filas.length <= 2;
                    const valor = fila.querySelector('[data-importe]').value;
                    if (/^[0-9]{1,9}(?:\.[0-9]{1,2})?$/.test(valor)) {
                        const [entero, decimal = ''] = valor.split('.');
                        montos[fila.querySelector('[data-lado]').value] += Number(entero) * 100 + Number(decimal.padEnd(2, '0'));
                    }
                });
                agregar.disabled = filas.length >= 24;
                totales.textContent = 'Debe ' + moneda.format(montos.D / 100) + ' · Haber ' + moneda.format(montos.H / 100);
            }

            agregar.addEventListener('click', () => {
                const fila = plantilla.content.cloneNode(true);
                const cuenta = fila.querySelector('select');
                partidas.append(fila);
                actualizar();
                cuenta.focus();
            });
            partidas.addEventListener('click', evento => {
                const quitar = evento.target.closest('[data-quitar]');
                if (quitar && !quitar.disabled) {
                    quitar.closest('[data-partida]').remove();
                    actualizar();
                    agregar.focus();
                }
            });
            partidas.addEventListener('input', actualizar);
            actualizar();
        })();
    </script>
@endpush
