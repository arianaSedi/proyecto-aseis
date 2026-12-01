@extends('layouts.sistema')

@section('titulo', 'Alternativas de inversión')

@section('contenido')
    @php
        $maqueta = request()->routeIs('maqueta.*');
        $editar = ! $maqueta && Gate::allows('alternativas.editar');
        $eliminar = ! $maqueta && Gate::check(\App\Support\NavegacionEconomica::BORRADO);
    @endphp

    <x-encabezado-modulo icono="alternativas" titulo="Alternativas de inversión">
        <x-slot:descripcion>Cada alternativa debe tener al menos dos cotizaciones de proveedores distintos. El costo inicial de la evaluación sale de la cotización y su evidencia.</x-slot:descripcion>
        @if (! $maqueta)
            @can('alternativas.crear')
                <x-boton :href="route('alternativas.create')">+ Nueva alternativa</x-boton>
            @endcan
        @endif
    </x-encabezado-modulo>

    @unless ($maqueta)
        <form method="GET" action="{{ route('alternativas.index') }}" class="buscador mb-6" role="search">
            <label for="proveedor" class="sr-only">Buscar proveedor</label>
            <div class="buscador-campo">
                <x-icono nombre="buscar" class="h-5 w-5 text-slate-400" />
                <input id="proveedor" name="proveedor" value="{{ $proveedor }}" maxlength="255"
                       placeholder="Buscar por proveedor, por ejemplo: Soluciones Centroamérica">
            </div>
            <x-boton>Buscar</x-boton>
            @if (filled($proveedor))
                <x-boton variante="secundario" :href="route('alternativas.index')">Limpiar</x-boton>
            @endif
        </form>
    @endunless

    <div class="grid gap-6 lg:grid-cols-2">
        @forelse ($alternativas as $a)
            @php
                $total = $a->cotizaciones->count();
                $proveedores = $a->cotizaciones->unique(fn ($c) => mb_strtolower(trim($c->proveedor)))->count();
                $minimo = $a->cotizaciones->min('monto');
                $maximo = $a->cotizaciones->max('monto');
            @endphp

                        <article class="alt-tarjeta">
                {{-- Encabezado --}}
                <div class="flex items-start gap-4">
                    <span class="alt-codigo">{{ $a->codigo }}</span>
                    <div class="min-w-0 flex-1">
                        <h2 class="text-lg leading-snug font-semibold text-noche-900">{{ $a->nombre }}</h2>
                        @if (($proveedor ?? '') !== '')
                            <p class="alt-estado">{{ $total }} coincidencias</p>
                        @else
                            <p @class(['alt-estado', 'alt-estado-ok' => $proveedores >= 2, 'alt-estado-pendiente' => $proveedores < 2])>
                                {{ $total }} cotizaciones · {{ $proveedores }} proveedores
                            </p>
                        @endif
                    </div>
                </div>

                @if ($a->descripcion)
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">{{ $a->descripcion }}</p>
                @endif

                {{-- Supuestos de la alternativa --}}
                <dl class="alt-supuestos">
                    <div>
                        <dt>Vida útil</dt>
                        <dd>{{ $a->vida_util }} años</dd>
                    </div>
                    <div>
                        <dt>Salvamento</dt>
                        <dd>{{ (float) $a->porcentaje_salvamento }} %</dd>
                    </div>
                    <div>
                        <dt>Costo anual</dt>
                        <dd>${{ number_format($a->costos_anuales, 2) }}</dd>
                    </div>
                    <div>
                        <dt>Ahorro anual</dt>
                        <dd>${{ number_format($a->ingresos_anuales, 2) }}</dd>
                    </div>
                </dl>

                {{-- Cotizaciones --}}
                <p class="alt-subtitulo">Cotizaciones</p>
                <ul class="alt-cotizaciones">
                    @foreach ($a->cotizaciones as $c)
                        <li>
                            <span class="alt-cotizacion-codigo">{{ $c->codigo }}</span>
                            <span class="min-w-0 flex-1 truncate">{{ $c->proveedor }}</span>
                            @if ($total >= 2 && (float) $c->monto === (float) $minimo)
                                <span class="alt-menor">Menor</span>
                            @endif
                            <span class="font-semibold tabular-nums">${{ number_format($c->monto, 2) }}</span>
                        </li>
                    @endforeach
                </ul>

                {{-- Pie: rango y acciones --}}
                <div class="alt-pie">
                    <p class="text-xs text-slate-500">
                        @if ($total >= 2)
                            Rango ${{ number_format($minimo, 2) }} – ${{ number_format($maximo, 2) }}
                            · diferencia ${{ number_format($maximo - $minimo, 2) }}
                        @endif
                    </p>
                    <div class="flex items-center gap-2">
                        @if ($eliminar)
                            <form method="POST" action="{{ route('alternativas.destroy', $a->id) }}"
                                  onsubmit="return confirm('¿Eliminar esta alternativa y sus cotizaciones?')">
                                @csrf
                                @method('DELETE')
                                <button class="alt-eliminar">Eliminar</button>
                            </form>
                        @endif
                        @if ($editar)
                            <x-boton :href="route('alternativas.edit', $a->id)" variante="secundario">Editar</x-boton>
                        @endif
                        <x-boton :href="$maqueta ? route('maqueta.alternativas.ver', $a->codigo) : route('alternativas.show', $a->id)">Ver detalle</x-boton>
                    </div>
                </div>
            </article>
        @empty
            <x-tarjeta class="lg:col-span-2">
                <p class="text-slate-500">{{ ($proveedor ?? '') !== '' ? 'No hay cotizaciones para ese proveedor.' : 'Todavía no hay alternativas registradas.' }}</p>
            </x-tarjeta>
        @endforelse
    </div>
@endsection