@extends('admin.layout')

@section('titulo', 'Historial de cambios')

@section('panel')
    <section class="detalle-tarjeta">
        <div class="detalle-cabecera">
            <div>
                <h2 class="text-lg font-semibold text-noche-900">Historial de cambios</h2>
                <p class="text-sm text-slate-500">Cambios de importes y accesos. Las fechas y horas corresponden a El Salvador.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('panel.historial') }}" class="analysis-form">
            <x-campo nombre="desde" etiqueta="Fecha desde" tipo="date" :valor="$filtros['desde'] ?? null" />
            <x-campo nombre="hasta" etiqueta="Fecha hasta" tipo="date" :valor="$filtros['hasta'] ?? null" />
            <label>
                Cambio realizado por
                <select name="actor_id">
                    <option value="">Todos los usuarios</option>
                    @foreach ($actores as $actor)
                        <option value="{{ $actor->actor_id }}" @selected(old('actor_id', $filtros['actor_id'] ?? null) == $actor->actor_id)>{{ $actor->actor_nombre }} (#{{ $actor->actor_id }})</option>
                    @endforeach
                </select>
                @error('actor_id') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <label>
                Tipo de registro afectado
                <select name="entidad">
                    <option value="">Todos los tipos</option>
                    @foreach ($entidades as $valor => $etiqueta)
                        <option value="{{ $valor }}" @selected(old('entidad', $filtros['entidad'] ?? null) === $valor)>{{ $etiqueta }}</option>
                    @endforeach
                </select>
                @error('entidad') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </label>
            <x-campo nombre="registro_id" etiqueta="Registro afectado (ID)" tipo="number" min="1" paso="1"
                     :valor="$filtros['registro_id'] ?? null" ayuda="Selecciona el tipo de registro para buscar por ID." />
            <div class="flex flex-wrap gap-2">
                <x-boton>Filtrar</x-boton>
                <x-boton variante="secundario" :href="route('panel.historial')">Limpiar filtros</x-boton>
            </div>
        </form>

        @if ($cambios->isEmpty())
            <div class="resultado-vacio">
                <x-icono nombre="reloj" class="h-8 w-8 text-slate-300" />
                @if ($actores->isEmpty())
                    <p>Todavía no hay cambios registrados.</p>
                @elseif ($cambios->total() === 0)
                    <p>No hay cambios que coincidan con los filtros.</p>
                @else
                    <p>No hay cambios en esta página.</p>
                @endif
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th class="text-left whitespace-nowrap">Fecha (El Salvador)</th>
                            <th class="text-left">Realizado por</th>
                            <th class="text-left">Registro afectado</th>
                            <th class="text-left">Campo</th>
                            <th class="text-left">Cambio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cambios as $cambio)
                            <tr class="align-top">
                                <td class="whitespace-nowrap text-slate-600 tabular-nums">{{ \Illuminate\Support\Carbon::parse($cambio->fecha, 'UTC')->tz($zonaHoraria)->format('d/m/Y H:i:s') }}</td>
                                <td>
                                    <span class="font-medium text-noche-900">{{ $cambio->actor_nombre }}</span>
                                    <span class="block text-xs text-slate-500">#{{ $cambio->actor_id }}</span>
                                </td>
                                <td>
                                    <span class="font-medium text-noche-900">{{ $cambio->referencia }}</span>
                                    <span class="block text-xs text-slate-500">{{ $entidades[$cambio->entidad] ?? $cambio->entidad }} #{{ $cambio->registro_id }}</span>
                                </td>
                                <td>{{ $cambio->campo }}</td>
                                <td>
                                    <span class="cambio-valor cambio-antes">{{ $cambio->anterior }}</span>
                                    <span class="text-slate-400">→</span>
                                    <span class="cambio-valor cambio-despues">{{ $cambio->nuevo }}</span>
                                    @if ($cambio->motivo !== null)
                                        <p class="mt-1 break-words text-sm text-slate-600"><strong>Motivo</strong> {{ $cambio->motivo }}</p>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if ($cambios->hasPages())
            <div class="mt-4">{{ $cambios->links() }}</div>
        @endif
    </section>
@endsection
