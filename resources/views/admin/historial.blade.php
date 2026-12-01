@extends('admin.layout')

@section('titulo', 'Historial de cambios')

@section('panel')
    <section class="detalle-tarjeta">
        <div class="detalle-cabecera">
            <div>
                <h2 class="text-lg font-semibold text-noche-900">Historial de cambios</h2>
                <p class="text-sm text-slate-500">Cambios de montos de cotizaciones y de accesos realizados desde el sistema. Horas en UTC.</p>
            </div>
        </div>

        @if ($cambios->isEmpty())
            <div class="resultado-vacio">
                <x-icono nombre="reloj" class="h-8 w-8 text-slate-300" />
                <p>Todavía no hay cambios registrados.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th class="text-left whitespace-nowrap">Fecha (UTC)</th>
                            <th class="text-left">Usuario</th>
                            <th class="text-left">Registro</th>
                            <th class="text-left">Campo</th>
                            <th class="text-left">Cambio</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cambios as $cambio)
                            <tr class="align-top">
                                <td class="whitespace-nowrap text-slate-600 tabular-nums">{{ $cambio->fecha }}</td>
                                <td>
                                    <span class="font-medium text-noche-900">{{ $cambio->actor_nombre }}</span>
                                    <span class="block text-xs text-slate-500">#{{ $cambio->actor_id }}</span>
                                </td>
                                <td>
                                    <span class="font-medium text-noche-900">{{ $cambio->referencia }}</span>
                                    <span class="block text-xs text-slate-500">{{ $cambio->entidad }} #{{ $cambio->registro_id }}</span>
                                </td>
                                <td>{{ $cambio->campo }}</td>
                                <td>
                                    <span class="cambio-valor cambio-antes">{{ $cambio->anterior }}</span>
                                    <span class="text-slate-400">→</span>
                                    <span class="cambio-valor cambio-despues">{{ $cambio->nuevo }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $cambios->links() }}</div>
        @endif
    </section>
@endsection