@extends('contabilidad.layout')

@section('titulo', 'Cierres mensuales')

@section('contabilidad')
    <div class="space-y-6">
        <x-tarjeta titulo="Estado del diario">
            @if ($vigente)
                <p class="text-sm">Cerrado hasta el <strong>{{ $vigente->fecha_corte }}</strong>, inclusive.</p>
                @can('contabilidad.cerrar')
                    <details class="mt-4" @if ($errors->has('motivo')) open @endif>
                        <summary class="cursor-pointer text-sm font-semibold">Reabrir cierre vigente</summary>
                        <p class="mt-2 text-sm text-slate-600">El cierre anterior, si existe, seguirá vigente.</p>
                        <form method="POST" action="{{ route('contabilidad.cierres.reabrir', $vigente->id) }}" class="mt-4 flex flex-wrap items-end gap-4">
                            @csrf
                            <x-campo nombre="motivo" etiqueta="Motivo de reapertura" class="w-full sm:max-w-sm" maxlength="500" required />
                            <x-boton variante="peligro">Reabrir corte</x-boton>
                        </form>
                    </details>
                @endcan
            @else
                <p class="text-sm">El diario está abierto.</p>
            @endif
        </x-tarjeta>

        @can('contabilidad.cerrar')
            @if (! $vigente || substr($vigente->fecha_corte, 0, 7) < $ultimoMes)
                <x-tarjeta titulo="Cerrar un mes"
                    subtitulo="Revisa la caja y el banco antes de cerrar. El cierre bloquea los asientos y reversiones del mes elegido y de todas las fechas anteriores.">
                    <form method="POST" action="{{ route('contabilidad.cierres.cerrar') }}" class="flex flex-wrap items-end gap-4">
                        @csrf
                        <x-campo nombre="mes" etiqueta="Mes de corte" tipo="month" :valor="$ultimoMes" :max="$ultimoMes" required />
                        <x-campo nombre="nota" etiqueta="Nota de revisión (opcional)" class="w-full sm:max-w-sm" maxlength="500" />
                        <x-boton>Cerrar mes</x-boton>
                    </form>
                </x-tarjeta>
            @endif
        @endcan

        <section aria-labelledby="historial-cierres">
            <h2 id="historial-cierres" class="section-title">Historial de cierres</h2>
            <div class="analysis-table">
                <table class="text-sm">
                    <thead><tr>
                        <th scope="col" class="text-left">Corte</th>
                        <th scope="col" class="text-left">Cierre</th>
                        <th scope="col" class="text-left">Reapertura</th>
                        <th scope="col" class="text-left">Reportes</th>
                    </tr></thead>
                    <tbody>
                        @forelse ($historial as $cierre)
                            <tr class="text-left">
                                <th scope="row" class="whitespace-nowrap">{{ $cierre->fecha_corte }}</th>
                                <td>
                                    <p>{{ $cierre->responsable }} · {{ $cierre->cerrado_en }}</p>
                                    @if ($cierre->nota)<p class="mt-1 break-words text-slate-600">{{ $cierre->nota }}</p>@endif
                                </td>
                                <td>
                                    @if ($cierre->reabierto_en)
                                        <p>{{ $cierre->revisor }} · {{ $cierre->reabierto_en }}</p>
                                        <p class="mt-1 break-words text-slate-600">{{ $cierre->motivo_reapertura }}</p>
                                    @else
                                        <x-insignia color="verde">Cerrado</x-insignia>
                                    @endif
                                </td>
                                <td>
                                    @if ($cierre->reabierto_en)
                                        —
                                    @else
                                        @php($filtros = ['desde' => substr($cierre->fecha_corte, 0, 7).'-01', 'hasta' => $cierre->fecha_corte])
                                        <div class="flex flex-wrap gap-x-3 gap-y-1">
                                            @foreach (['mayor' => 'Mayor', 'hoja' => 'Hoja de trabajo', 'estados' => 'Estados'] as $reporte => $nombre)
                                                <a href="{{ route('contabilidad.reporte', ['reporte' => $reporte] + $filtros) }}"
                                                    class="font-medium text-petroleo-700 underline">{{ $nombre }}</a>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-left text-slate-600">Aún no hay cierres registrados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $historial->links() }}</div>
        </section>
    </div>
@endsection
