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
    @endphp

    {{-- Encabezado --}}
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
        <div>
            <h2 class="text-2xl font-bold">{{ $alternativa->nombre }}</h2>
            <p class="mt-1 max-w-3xl text-slate-600">{{ $alternativa->descripcion }}</p>
        </div>
        <div class="flex gap-2">
            @if (! $maqueta && Gate::allows('alternativas.editar'))
                <x-boton :href="route('alternativas.edit', $alternativa->id)">Editar alternativa</x-boton>
            @endif
            <x-boton :href="route($maqueta ? 'maqueta.alternativas' : 'alternativas.index')" variante="secundario">Volver</x-boton>
        </div>
    </div>

    {{-- Supuestos --}}
    @php
        $supuestos = [
            ['Vida útil', $alternativa->vida_util . ' años'],
            ['Valor de salvamento', (float) $alternativa->porcentaje_salvamento . ' % de la inversión'],
            ['Costo fijo anual', '$' . number_format($alternativa->costos_anuales, 2)],
            ['Ahorro o ingreso anual', '$' . number_format($alternativa->ingresos_anuales, 2)],
        ];
    @endphp
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($supuestos as [$etiqueta, $valor])
            <div class="rounded-2xl bg-white p-5 shadow">
                <p class="text-xs uppercase tracking-wide text-slate-500">{{ $etiqueta }}</p>
                <x-insignia color="ambar" class="mt-2">Supuesto académico · Bloque A</x-insignia>
            </div>
        @endforeach
    </div>

    {{-- Cotizaciones --}}
    <x-tarjeta class="mb-6">
        <div class="mb-4 flex items-center justify-between gap-4">
            <div>
                <h2 class="text-lg font-semibold">Cotizaciones y evidencias</h2>
                <p class="text-sm text-slate-500">La guía pide comparar al menos dos proveedores distintos.</p>
            </div>
            <x-insignia :color="$proveedores >= 2 ? 'verde' : 'ambar'">{{ $total }} cotizaciones · {{ $proveedores }} proveedores</x-insignia>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-fondo-100 text-slate-600">
                    <tr>
                        <th class="px-3 py-2 text-left">Código</th>
                        <th class="px-3 py-2 text-left">Proveedor y equipo</th>
                        <th class="px-3 py-2 text-left">Fuente</th>
                        <th class="px-3 py-2 text-right">Inversión</th>
                        <th class="px-3 py-2 text-right">Salvamento ({{ (float) $alternativa->porcentaje_salvamento }} %)</th>
                        @if ($editarCotizacion || $eliminarCotizacion)
                            <th class="px-3 py-2 text-right">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($cotizaciones as $c)
                        <tr class="align-top">
                            <td class="px-3 py-3 font-semibold">
                                {{ $c->codigo }}
                                @if (! $maqueta && Gate::check(['evaluacion.ver', 'evaluacion.calcular']))
                                    <a class="block text-sm underline" href="{{ route('economia.evaluacion', ['cotizacion' => $c->codigo]) }}">Evaluar</a>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                <p class="font-medium">{{ $c->proveedor }}</p>
                                <p class="text-slate-600">{{ $c->descripcion }}</p>
                                @if ($c->condicion)
                                    <p class="mt-1 text-xs text-amber-700">{{ $c->condicion }}</p>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                <x-insignia :color="$c->tipo_fuente === 'estimacion' ? 'ambar' : 'azul'">
                                    {{ \App\Models\Cotizacion::TIPOS_FUENTE[$c->tipo_fuente] ?? $c->tipo_fuente }}
                                </x-insignia>
                                @if ($c->fecha)
                                    <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($c->fecha)->format('d/m/Y') }}</p>
                                @endif
                                @if ($c->archivo_url)
                                    <a href="{{ $c->archivo_url }}" target="_blank" class="mt-1 block text-xs text-blue-600 hover:underline">Ver evidencia</a>
                                @else
                                    <p class="mt-1 text-xs text-slate-400">Sin archivo</p>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right font-semibold">${{ number_format($c->monto, 2) }}</td>
                            <td class="px-3 py-3 text-right">${{ number_format($c->monto * $alternativa->porcentaje_salvamento / 100, 2) }}</td>
                            @if ($editarCotizacion || $eliminarCotizacion)
                                <td class="px-3 py-3 text-right">
                                    @if ($editarCotizacion)
                                        <a href="{{ route('cotizaciones.edit', $c->id) }}" class="text-petroleo-700 underline">Editar cotización</a>
                                    @endif
                                    @if ($eliminarCotizacion)
                                        <form method="POST" action="{{ route('cotizaciones.destroy', $c->id) }}"
                                              onsubmit="return confirm('¿Eliminar esta cotización?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-red-600 hover:underline">Eliminar</button>
                                        </form>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $editarCotizacion || $eliminarCotizacion ? 6 : 5 }}" class="px-3 py-6 text-center text-slate-500">Todavía no hay cotizaciones.</td>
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
            <p class="mt-4 rounded bg-fondo-100 p-3 text-sm">
                @if ($minimo->monto == $maximo->monto)
                    Todas las cotizaciones tienen el mismo monto de <strong>${{ number_format($minimo->monto, 2) }}</strong>.
                @else
                La cotización <strong>{{ $minimo->codigo }}</strong> cuesta
                <strong>${{ number_format($maximo->monto - $minimo->monto, 2) }}</strong> menos que
                <strong>{{ $maximo->codigo }}</strong>. La diferencia de precio por sí sola no determina cuál conviene:
                revisen garantía, accesorios y vigencia.
                @endif
            </p>
        @endif
    </x-tarjeta>

    @if (! $maqueta && Gate::allows('cotizaciones.crear'))
        <x-tarjeta titulo="Agregar cotización" subtitulo="Adjunta la captura, foto o PDF como evidencia.">
            @include('cotizaciones.form', ['cotizacion' => null])
        </x-tarjeta>
    @endif
@endsection
