@extends('layouts.sistema')

@section('titulo', 'Alternativa ' . $alternativa->codigo)

@section('contenido')
    @php
        $maqueta = request()->routeIs('maqueta.*');
        $editarCotizacion = ! $maqueta && Gate::allows('cotizaciones.editar');
        $eliminarCotizacion = ! $maqueta && Gate::allows('cotizaciones.eliminar');
        $cotizaciones = $alternativa->cotizaciones;
        $total = $cotizaciones->count();
        $proveedores = $cotizaciones->unique(fn ($c) => mb_strtolower(trim($c->proveedor)))->count();
        $menorMonto = $cotizaciones->min('monto');

        $supuestos = [
            ['Vida útil', $alternativa->vida_util . ' años'],
            ['Valor de salvamento', (float) $alternativa->porcentaje_salvamento . ' % de la inversión'],
            ['Costo fijo anual', '$' . number_format($alternativa->costos_anuales, 2)],
            ['Ahorro o ingreso anual', '$' . number_format($alternativa->ingresos_anuales, 2)],
            ['Fuente de los supuestos', $alternativa->fuente_supuestos ?? 'Sin fuente registrada'],
        ];
    @endphp

    {{-- Encabezado --}}
    <x-encabezado-modulo icono="alternativas" :titulo="$alternativa->nombre" :seccion="'Alternativa ' . $alternativa->codigo">
        <x-slot:descripcion>{{ $alternativa->descripcion }}</x-slot:descripcion>
        <div class="flex gap-2">
            <x-boton :href="route($maqueta ? 'maqueta.alternativas' : 'alternativas.index')" variante="secundario">Volver</x-boton>
            @if (! $maqueta && Gate::allows('alternativas.editar'))
                <x-boton :href="route('alternativas.edit', $alternativa->id)">Editar alternativa</x-boton>
            @endif
        </div>
    </x-encabezado-modulo>

    {{-- Supuestos --}}
    <section class="detalle-tarjeta mb-6">
        <div class="detalle-cabecera">
            <div>
                <h2 class="text-lg font-semibold text-noche-900">Supuestos de la evaluación</h2>
                <p class="text-sm text-slate-500">Datos que usa el sistema para calcular VPN, TIR, CAUE y B/C.</p>
            </div>
            <x-insignia color="ambar">Supuesto académico · Bloque A</x-insignia>
        </div>
        <dl class="detalle-supuestos">
            @foreach ($supuestos as [$etiqueta, $valor])
                <div>
                    <dt>{{ $etiqueta }}</dt>
                    <dd>{{ $valor }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- Cotizaciones --}}
    <section class="detalle-tarjeta mb-6">
        <div class="detalle-cabecera">
            <div>
                <h2 class="text-lg font-semibold text-noche-900">Cotizaciones y evidencias</h2>
                <p class="text-sm text-slate-500">La guía pide comparar al menos dos proveedores distintos.</p>
            </div>
            <p @class(['alt-estado', 'alt-estado-ok' => $proveedores >= 2, 'alt-estado-pendiente' => $proveedores < 2])>
                {{ $total }} cotizaciones · {{ $proveedores }} proveedores
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th class="text-left">Código</th>
                        <th class="text-left">Proveedor y equipo</th>
                        <th class="text-left">Fuente</th>
                        <th class="text-right whitespace-nowrap">Inversión</th>
                        <th class="text-right whitespace-nowrap">Salvamento ({{ (float) $alternativa->porcentaje_salvamento }} %)</th>
                        @if ($editarCotizacion || $eliminarCotizacion)
                            <th class="text-right">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cotizaciones as $c)
                        <tr class="align-top">
                            <td>
                                <span class="alt-cotizacion-codigo">{{ $c->codigo }}</span>
                                @if (! $maqueta && Gate::check(['evaluacion.ver', 'evaluacion.calcular']))
                                    <a class="enlace-evaluar" href="{{ route('economia.evaluacion', ['cotizacion' => $c->codigo]) }}">Evaluar →</a>
                                @endif
                            </td>
                            <td class="min-w-56">
                                <p class="font-semibold text-noche-900">{{ $c->proveedor }}</p>
                                <p class="text-slate-600">{{ $c->descripcion }}</p>
                                @if ($c->condicion)
                                    <p class="nota-condicion">{{ $c->condicion }}</p>
                                @endif
                            </td>
                            <td class="min-w-40">
                                <x-insignia :color="$c->tipo_fuente === 'estimacion' ? 'ambar' : 'azul'">
                                    {{ \App\Models\Cotizacion::TIPOS_FUENTE[$c->tipo_fuente] ?? $c->tipo_fuente }}
                                </x-insignia>
                                @if ($c->fecha)
                                    <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($c->fecha)->format('d/m/Y') }}</p>
                                @endif
                                @if ($c->archivo_url)
                                    <a href="{{ $c->archivo_url }}" target="_blank" class="mt-1 inline-flex items-center gap-1 text-xs font-medium text-petroleo-600 hover:underline">
                                        <x-icono nombre="documento" class="h-3.5 w-3.5" /> Ver evidencia
                                    </a>
                                @else
                                    <p class="mt-1 text-xs text-slate-400">Sin archivo</p>
                                @endif
                            </td>
                            <td class="text-right font-semibold whitespace-nowrap">
                                ${{ number_format($c->monto, 2) }}
                                @if ($total >= 2 && (float) $c->monto === (float) $menorMonto)
                                    <span class="alt-menor mt-1 block w-fit ml-auto">Menor</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">${{ number_format($c->monto * $alternativa->porcentaje_salvamento / 100, 2) }}</td>
                            @if ($editarCotizacion || $eliminarCotizacion)
                                <td>
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($editarCotizacion)
                                            <a href="{{ route('cotizaciones.edit', $c->id) }}" class="accion-tabla" title="Editar cotización">Editar</a>
                                        @endif
                                        @if ($eliminarCotizacion)
                                            <form method="POST" action="{{ route('cotizaciones.destroy', $c->id) }}"
                                                  onsubmit="return confirm('¿Eliminar esta cotización?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="accion-tabla accion-peligro">Eliminar</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $editarCotizacion || $eliminarCotizacion ? 6 : 5 }}" class="py-6 text-center text-slate-500">Todavía no hay cotizaciones.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($total >= 2)
            @php
                $minimo = $cotizaciones->sortBy('monto')->first();
                $maximo = $cotizaciones->sortByDesc('monto')->first();
            @endphp
            <div class="detalle-nota">
                <x-icono nombre="alerta" class="mt-0.5 h-5 w-5 text-petroleo-600" />
                <p>
                    @if ($minimo->monto == $maximo->monto)
                        Todas las cotizaciones tienen el mismo monto de <strong>${{ number_format($minimo->monto, 2) }}</strong>.
                    @else
                        La cotización <strong>{{ $minimo->codigo }}</strong> cuesta
                        <strong>${{ number_format($maximo->monto - $minimo->monto, 2) }}</strong> menos que
                        <strong>{{ $maximo->codigo }}</strong>. La diferencia de precio por sí sola no determina cuál conviene:
                        revisen garantía, accesorios y vigencia.
                    @endif
                </p>
            </div>
        @endif
    </section>

    @if (! $maqueta && Gate::allows('cotizaciones.crear'))
        <x-tarjeta titulo="Agregar cotización" subtitulo="Adjunta la captura, foto o PDF como evidencia.">
            @include('cotizaciones.form', ['cotizacion' => null])
        </x-tarjeta>
    @endif
@endsection