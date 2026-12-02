@extends('layouts.sistema')

@section('titulo', 'Evaluación económica')

@section('contenido')
    @php
        // Criterio principal: mayor VPN (con vidas iguales coincide con el menor CAUE)
        $mejor = $resultados->sortByDesc('vpn')->first();
        $vidasIguales = $resultados->pluck('vida_util')->unique()->count() === 1;
        $maxVpn = max($resultados->map(fn ($r) => abs($r->vpn))->max(), 0.01);

        $dinero = fn ($v) => $v === null ? '—' : ($v < 0 ? '−$' : '$') . number_format(abs($v), 2);
        $pct = fn ($v) => $v === null ? 'Indeterminada' : rtrim(rtrim(number_format($v * 100, 4, '.', ''), '0'), '.') . ' %';
        $esMejor = fn ($r) => $vidasIguales && $mejor && $r->codigo === $mejor->codigo;
    @endphp

    <x-encabezado-modulo icono="evaluacion" titulo="Evaluación económica">
        <x-slot:descripcion>
            Comparación de las cotizaciones de cada alternativa con VPN, TIR, CAUE y relación beneficio/costo.
            <span class="mt-2 flex items-center gap-1.5 text-xs text-slate-500">
                <x-icono nombre="documento" class="h-4 w-4" /> Fuente de la TMAR: {{ $fuenteTmar ?? 'sin fuente' }}
            </span>
        </x-slot:descripcion>
        <form method="GET" action="{{ url()->current() }}" class="flex items-end gap-2">
            @if ($filtrada ?? false)
                <input type="hidden" name="cotizacion" value="{{ $mejor->codigo }}">
                <x-boton variante="secundario" :href="route('economia.evaluacion', request()->only('tmar'))">Comparar todas</x-boton>
            @endif
            <label class="text-sm">
                <span class="mb-1 block text-slate-600">TMAR (%)</span>
                <input type="number" name="tmar" step="0.0001" min="0" max="1000" value="{{ round($tmar * 100, 4) }}"
                       class="w-28 rounded-xl border border-fondo-300 bg-white px-3 py-2 focus:border-petroleo-500 focus:ring-2 focus:ring-petroleo-100 focus:outline-none">
            </label>
            <x-boton>Recalcular</x-boton>
            @unless (request()->routeIs('maqueta.*'))
                <x-boton variante="secundario" :href="route('economia.evaluacion.exportar', request()->only('tmar'))">Exportar a Excel</x-boton>
            @endunless
            <x-boton variante="secundario" type="button" onclick="window.print()">Imprimir / PDF</x-boton>
        </form>
    </x-encabezado-modulo>

    @if ($resultados->isEmpty())
        <x-tarjeta>
            <p class="text-slate-500">Todavía no hay cotizaciones para evaluar.</p>
        </x-tarjeta>
    @else

        {{-- Conclusión --}}
        @if ($filtrada ?? false)
            <div class="detalle-nota mb-6 mt-0">
                <x-icono nombre="documento" class="mt-0.5 h-5 w-5 text-petroleo-600" />
                <p>Evaluación individual de la cotización {{ $mejor->codigo }}.</p>
            </div>
        @elseif (! $vidasIguales)
            <div class="detalle-nota mb-6 mt-0">
                <x-icono nombre="alerta" class="mt-0.5 h-5 w-5 text-amber-600" />
                <p>Las vidas útiles difieren. Acuerden un horizonte común antes de escoger una inversión por su VPN.</p>
            </div>
        @elseif ($mejor->vpn >= 0)
            <div class="recomendacion mb-6">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="recomendacion-icono"><x-icono nombre="escudo" class="h-6 w-6" /></span>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold tracking-wider text-emerald-700 uppercase">Mayor VPN con los supuestos indicados</p>
                        <p class="mt-1 text-xl font-bold text-noche-900">{{ $mejor->codigo }} · {{ $mejor->nombre }}</p>
                        <p class="mt-1 text-sm text-slate-600">
                            {{ $mejor->proveedor }}. Tiene el mayor VPN ({{ $dinero($mejor->vpn) }}) a una TMAR de {{ $pct($tmar) }},
                            con TIR de {{ $pct($mejor->tir) }} y B/C de {{ $mejor->bc === null ? '—' : number_format($mejor->bc, 2) }}.
                        </p>
                    </div>
                </div>
                <dl class="recomendacion-datos">
                    <div><dt>VPN</dt><dd>{{ $dinero($mejor->vpn) }}</dd></div>
                    <div><dt>TIR</dt><dd>{{ $pct($mejor->tir) }}</dd></div>
                    <div><dt>B/C</dt><dd>{{ $mejor->bc === null ? '—' : number_format($mejor->bc, 2) }}</dd></div>
                </dl>
            </div>
        @else
            <div class="mb-6 flex gap-3 rounded-2xl border border-red-200 bg-red-50 p-5">
                <x-icono nombre="alerta" class="mt-0.5 h-5 w-5 text-red-600" />
                <div>
                    <p class="font-semibold text-red-700">Ninguna opción alcanza la TMAR de {{ $pct($tmar) }}.</p>
                    <p class="text-slate-600">La menos desfavorable es {{ $mejor->codigo }} (VPN {{ $dinero($mejor->vpn) }}).</p>
                </div>
            </div>
        @endif

        {{-- Resumen por cotización --}}
        <h2 class="section-title">Resumen por cotización</h2>
        <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($resultados as $r)
                <article @class(['ev-tarjeta', 'ev-tarjeta-mejor' => $esMejor($r)])>
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2">
                            <span class="alt-cotizacion-codigo">{{ $r->codigo }}</span>
                            <span class="text-xs text-slate-500">Alternativa {{ $r->alternativa }}</span>
                        </span>
                        <span @class(['ev-estado', 'ev-estado-si' => $r->vpn >= 0, 'ev-estado-no' => $r->vpn < 0])>
                            {{ $r->vpn >= 0 ? 'Aceptable' : 'No aceptable' }}
                        </span>
                    </div>

                    <p class="ev-nombre" title="{{ $r->nombre }}">{{ $r->nombre }}</p>
                    <p class="truncate text-xs text-slate-500" title="{{ $r->proveedor }} · {{ $r->fuente ?? 'Referencia histórica' }}">
                        {{ $r->proveedor }} · {{ $r->fuente ?? 'Referencia histórica' }}
                    </p>

                    <p class="mb-2 text-xs text-slate-500">{{ $r->condicion ?? "" }}</p>
                    <div class="ev-vpn">
                        <span>VPN</span>
                        <strong @class(['text-emerald-600' => $r->vpn >= 0, 'text-red-600' => $r->vpn < 0])>{{ $dinero($r->vpn) }}</strong>
                    </div>

                    <dl class="ev-datos">
                        <div><dt>Inversión</dt><dd>{{ $dinero($r->inversion) }}</dd></div>
                        <div><dt>TIR</dt><dd>{{ $pct($r->tir) }}</dd></div>
                        <div><dt>CAUE</dt><dd>{{ $dinero($r->caue) }}</dd></div>
                        <div><dt>B/C</dt><dd>{{ $r->bc === null ? '—' : number_format($r->bc, 4) }}</dd></div>
                        <div class="col-span-2"><dt>Recuperación</dt><dd>{{ $r->recuperacion === null ? '—' : number_format($r->recuperacion, 2) . ' años' }}</dd></div>
                    </dl>
                </article>
            @endforeach
        </div>

        {{-- Gráfico de VPN y criterios --}}
        <div class="mb-6 grid items-start gap-6 lg:grid-cols-3">
            <section class="detalle-tarjeta lg:col-span-2">
                <div class="detalle-cabecera">
                    <div>
                        <h2 class="text-lg font-semibold text-noche-900">VPN por cotización</h2>
                        <p class="text-sm text-slate-500">Verde: alcanza la TMAR. Rojo: no la alcanza.</p>
                    </div>
                </div>
                <div class="space-y-3">
                    @foreach ($resultados as $r)
                        <div class="flex items-center gap-3 text-sm">
                            <span class="w-8 font-semibold">{{ $r->codigo }}</span>
                            <meter class="barra-medida barra-vpn {{ $r->vpn >= 0 ? 'barra-vpn-positivo' : 'barra-vpn-negativo' }}"
                                   max="{{ $maxVpn }}" value="{{ max(abs($r->vpn), $maxVpn / 100) }}" aria-hidden="true"></meter>
                            <span class="w-24 text-right font-semibold tabular-nums">{{ $dinero($r->vpn) }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="detalle-tarjeta">
                <h2 class="mb-3 text-lg font-semibold text-noche-900">Criterios de decisión</h2>
                <ul class="ev-criterios">
                    <li><strong>VPN ≥ 0</strong> La opción alcanza la TMAR. Compare los VPN con el mismo horizonte.</li>
                    <li><strong>TIR ≥ TMAR</strong> La opción rinde más que la tasa mínima exigida.</li>
                    <li><strong>CAUE menor</strong> Con la misma vida útil, elige la misma opción que el VPN.</li>
                    <li><strong>B/C ≥ 1</strong> Los beneficios en valor presente superan a los costos.</li>
                </ul>
            </section>
        </div>

        {{-- Tabla comparativa --}}
        <section class="detalle-tarjeta mb-6">
            <div class="detalle-cabecera">
                <div>
                    <h2 class="text-lg font-semibold text-noche-900">Comparación detallada</h2>
                    <p class="text-sm text-slate-500">Ingresos y costos constantes al cierre de cada año. El salvamento se recibe en el último año.</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="tabla-datos">
                    <thead>
                        <tr>
                            <th class="text-left">Concepto</th>
                            @foreach ($resultados as $r)
                                <th @class(['text-right', 'ev-columna-mejor' => $esMejor($r)])>{{ $r->codigo }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $filas = [
                                ['Vida útil', fn ($r) => $r->vida_util.' años', false],
                                ['Inversión inicial (P)', fn ($r) => $dinero($r->inversion), false],
                                ['Valor de salvamento (S)', fn ($r) => $dinero($r->salvamento), false],
                                ['Costo fijo anual (C)', fn ($r) => $dinero($r->costos_anuales), false],
                                ['Ahorro anual (I)', fn ($r) => $dinero($r->ingresos_anuales), false],
                                ['Flujo neto anual (I − C)', fn ($r) => $dinero($r->ingresos_anuales - $r->costos_anuales), false],
                                ['VPN', fn ($r) => $dinero($r->vpn), true],
                                ['TIR', fn ($r) => $pct($r->tir), true],
                                ['CAUE (negativo = beneficio anual)', fn ($r) => $dinero($r->caue), true],
                                ['Relación B/C', fn ($r) => $r->bc === null ? '—' : number_format($r->bc, 4), true],
                                ['Recuperación simple', fn ($r) => $r->recuperacion === null ? '—' : number_format($r->recuperacion, 2) . ' años', false],
                                ['Fuente de los supuestos', fn ($r) => $r->fuente_supuestos ?? 'Sin fuente registrada', false],
                            ];
                        @endphp
                        @foreach ($filas as [$etiqueta, $valor, $resaltar])
                            <tr @class(['ev-fila-indicador' => $resaltar])>
                                <td>{{ $etiqueta }}</td>
                                @foreach ($resultados as $r)
                                    <td @class(['text-right tabular-nums whitespace-nowrap', 'ev-columna-mejor' => $esMejor($r)])>{{ $valor($r) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                        <tr>
                            <td>Decisión</td>
                            @foreach ($resultados as $r)
                                <td @class(['text-right', 'ev-columna-mejor' => $esMejor($r)])>
                                    <span @class(['ev-estado', 'ev-estado-si' => $r->vpn >= 0, 'ev-estado-no' => $r->vpn < 0])>
                                        {{ $r->vpn >= 0 ? 'Aceptable' : 'No aceptable' }}
                                    </span>
                                </td>
                            @endforeach
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="mt-4 text-xs text-slate-500">
                Los supuestos (vida útil, salvamento, costo fijo y ahorro anual) y la fuente de cada precio se consultan en
                <a href="{{ route(request()->routeIs('maqueta.*') ? 'maqueta.alternativas' : 'alternativas.index') }}" class="font-medium text-petroleo-600 hover:underline">Alternativas</a>.
            </p>
        </section>

        @include('evaluacion._analisis')
        @include('evaluacion._memoria')
    @endif
@endsection