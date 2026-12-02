@extends('contabilidad.layout')

@section('titulo', 'Asiento #'.$asiento->id)

@section('contabilidad')
    @php
        $dinero = \App\Support\DineroContable::formato(...);
    @endphp
    <x-tarjeta :titulo="$asiento->concepto" :subtitulo="$asiento->fecha.' · '.$tipos[$asiento->tipo]">
        <dl class="grid gap-3 text-sm sm:grid-cols-2">
            <div><dt class="text-slate-600">Registrado por</dt><dd>{{ $asiento->registrado_por }}</dd></div>
            @if ($asiento->responsable)
                <div><dt class="text-slate-600">Responsable</dt><dd>{{ $asiento->responsable }}</dd></div>
            @endif
            @if ($asiento->medio)
                <div><dt class="text-slate-600">Medio de pago</dt><dd>{{ $medios[$asiento->medio] }}</dd></div>
            @endif
            @if ($asiento->referencia)
                <div><dt class="text-slate-600">Referencia</dt><dd>{{ $asiento->referencia }}</dd></div>
            @endif
        </dl>
        <div class="mt-4 flex flex-wrap gap-3">
            @if ($asiento->archivo)
                <x-boton variante="secundario" :href="route('contabilidad.evidencia', $asiento->id)">Descargar evidencia</x-boton>
            @endif
            @if ($caja)
                <x-boton variante="secundario" :href="route('contabilidad.caja').'#caja-'.$caja->id">Caja general {{ $caja->referencia }}</x-boton>
            @endif
            @if ($evento)
                <x-boton variante="secundario" :href="route('costos.evento', $evento->id)">{{ $evento->nombre }}</x-boton>
            @endif
            @if ($asiento->reversion_de || $reversion)
                <x-boton variante="secundario" :href="route('contabilidad.asiento', $asiento->reversion_de ?? $reversion)">
                    {{ $asiento->reversion_de ? 'Ver asiento original' : 'Ver reversión' }}
                </x-boton>
            @endif
        </div>
    </x-tarjeta>
    <div class="analysis-table mt-6">
        <table class="text-sm">
            <thead><tr><th scope="col" class="text-left">Cuenta</th><th scope="col">Debe</th><th scope="col">Haber</th></tr></thead>
            <tbody>
                @foreach ($partidas as $partida)
                    <tr>
                        <td class="text-left">{{ $partida->codigo }} · {{ $partida->nombre }}</td>
                        <td>{{ $partida->lado === 'D' ? $dinero($partida->centavos) : '—' }}</td>
                        <td>{{ $partida->lado === 'H' ? $dinero($partida->centavos) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot class="font-semibold"><tr>
                <th scope="row" class="text-left">Total</th>
                <td>{{ $dinero($partidas->where('lado', 'D')->sum('centavos')) }}</td>
                <td>{{ $dinero($partidas->where('lado', 'H')->sum('centavos')) }}</td>
            </tr></tfoot>
        </table>
    </div>
    @can('contabilidad.registrar')
        @if (! $asiento->reversion_de && ! $reversion)
            @php($fechaMinima = max($asiento->fecha, $primeraFechaAbierta ?? ''))
            <details class="mt-6 rounded-2xl bg-white p-5 shadow-sm" @if ($errors->any()) open @endif>
                <summary class="cursor-pointer font-semibold">Revertir asiento</summary>
                <p class="mt-2 text-sm text-slate-600">La reversión crea un asiento con el debe y el haber invertidos y conserva el asiento original.</p>
                <form method="POST" action="{{ route('contabilidad.revertir', $asiento->id) }}" class="mt-4 grid items-end gap-4 sm:grid-cols-[1fr_2fr_auto]">
                    @csrf
                    <x-campo nombre="fecha" etiqueta="Fecha de reversión" tipo="date" :valor="max($fechaMinima, now()->toDateString())" :min="$fechaMinima" required />
                    <x-campo nombre="motivo" etiqueta="Motivo de la reversión" maxlength="255" required />
                    <x-boton>Registrar reversión</x-boton>
                </form>
            </details>
        @endif
    @endcan
@endsection
