@extends('layouts.sistema')

@section('titulo', 'Depreciación')

@section('contenido')
    @php
        $metodos = [
            'linea_recta' => ['Línea recta', 'Reparte la misma depreciación cada año.'],
            'suma_digitos' => ['Suma de dígitos de los años (SDA)', 'Deprecia más en los primeros años.'],
        ];

        $P = $seleccionada->inversion;
        $S = $seleccionada->salvamento;
        $n = $seleccionada->vida_util;
        $base = $P - $S;
        $sda = $n * ($n + 1) / 2;

        $dinero = fn ($v) => ($v < 0 ? '−$' : '$') . number_format(abs($v), 2);
        $diferencia = fn ($v) => (round($v, 2) > 0 ? '+$' : (round($v, 2) < 0 ? '−$' : '$')) . number_format(abs($v), 2);
        $maximo = max($tablas['suma_digitos'][0]['depreciacion'] ?? 0, $tablas['linea_recta'][0]['depreciacion'] ?? 0, 0.01);
    @endphp

    <x-encabezado-modulo icono="depreciacion" titulo="Depreciación">
        <x-slot:descripcion>Cuadro de depreciación por cotización con dos métodos. La depreciación no es salida de efectivo, pero reduce la utilidad gravable en la evaluación después de impuestos.</x-slot:descripcion>
    </x-encabezado-modulo>

    {{-- Selector de cotización --}}
    <nav class="selector-cotizacion mb-6" aria-label="Cotización">
        @foreach ($cotizaciones as $c)
            <a href="{{ request()->fullUrlWithQuery(['cotizacion' => $c->codigo]) }}"
               @if ($c->codigo === $seleccionada->codigo) aria-current="true" @endif>
                <strong>{{ $c->codigo }}</strong>
                <span>{{ $c->proveedor }}</span>
            </a>
        @endforeach
    </nav>

    {{-- Datos de la cotización --}}
    <section class="detalle-tarjeta mb-6">
        <div class="detalle-cabecera">
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-wider text-petroleo-600 uppercase">Alternativa {{ $seleccionada->alternativa }} · Cotización {{ $seleccionada->codigo }}</p>
                <h2 class="mt-1 text-lg font-semibold text-noche-900">{{ $seleccionada->nombre }}</h2>
                <p class="text-sm text-slate-500">{{ $seleccionada->proveedor }}</p>
            </div>
        </div>
        <dl class="detalle-supuestos">
            <div>
                <dt>Costo (P)</dt>
                <dd>{{ $dinero($P) }}</dd>
            </div>
            <div>
                <dt>Salvamento (S)</dt>
                <dd>{{ $dinero($S) }}</dd>
            </div>
            <div>
                <dt>Vida útil (n)</dt>
                <dd>{{ $n }} años</dd>
            </div>
            <div>
                <dt>Base depreciable (P − S)</dt>
                <dd class="dato-destacado">{{ $dinero($base) }}</dd>
            </div>
        </dl>
        <p class="mt-3 text-xs text-slate-500">
            Base depreciable = P − S = {{ number_format($P, 2) }} − {{ number_format($S, 2) }} = <strong>{{ $dinero($base) }}</strong>
        </p>
    </section>

    {{-- Cuadros por método --}}
    <div class="mb-6 grid items-start gap-6 lg:grid-cols-2">
        @foreach ($metodos as $clave => [$nombre, $nota])
            @php
                $tabla = $tablas[$clave];
                $total = array_sum(array_column($tabla, 'depreciacion'));
                $cuadra = abs($total - $base) < 0.01;
            @endphp
            <section class="detalle-tarjeta">
                <div class="detalle-cabecera">
                    <div>
                        <h2 class="text-lg font-semibold text-noche-900">{{ $nombre }}</h2>
                        <p class="text-sm text-slate-500">{{ $nota }}</p>
                    </div>
                    <span @class(['ev-estado', 'ev-estado-si' => $cuadra, 'ev-estado-revisar' => ! $cuadra])>
                        {{ $cuadra ? 'Cuadra con P − S' : 'Revisar' }}
                    </span>
                </div>

                <div class="resultado-formula mb-4">
                    <div class="formula-matematica">
                        @if ($clave === 'linea_recta')
                            <math display="block">
                                <mi>D</mi><mo>=</mo>
                                <mfrac><mrow><mi>P</mi><mo>−</mo><mi>S</mi></mrow><mi>n</mi></mfrac><mo>=</mo>
                                <mfrac><mn>{{ number_format($base, 2) }}</mn><mn>{{ $n }}</mn></mfrac><mo>=</mo>
                                <mtext>{{ $dinero($base / $n) }} por año</mtext>
                            </math>
                        @else
                            <math display="block">
                                <mi>SDA</mi><mo>=</mo><mfrac><mrow><mi>n</mi><mo>(</mo><mi>n</mi><mo>+</mo><mn>1</mn><mo>)</mo></mrow><mn>2</mn></mfrac><mo>=</mo><mn>{{ $sda }}</mn>
                            </math>
                            <math display="block">
                                <msub><mi>D</mi><mi>t</mi></msub><mo>=</mo>
                                <mfrac><mtext>años restantes</mtext><mn>{{ $sda }}</mn></mfrac><mo>×</mo><mn>{{ number_format($base, 2) }}</mn>
                            </math>
                        @endif
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="tabla-datos tabla-compacta">
                        <thead>
                            <tr>
                                <th class="text-left">Año</th>
                                @if ($clave === 'suma_digitos')
                                    <th class="text-right">Fracción</th>
                                @endif
                                <th class="text-right">Depreciación</th>
                                <th class="text-right">Acumulada</th>
                                <th class="text-right whitespace-nowrap">Valor en libros</th>
                            </tr>
                        </thead>
                        <tbody class="tabular-nums">
                            <tr class="text-slate-400">
                                <td>0</td>
                                @if ($clave === 'suma_digitos')
                                    <td></td>
                                @endif
                                <td class="text-right">—</td>
                                <td class="text-right">—</td>
                                <td class="text-right">{{ $dinero($P) }}</td>
                            </tr>
                            @foreach ($tabla as $fila)
                                <tr>
                                    <td>{{ $fila['anio'] }}</td>
                                    @if ($clave === 'suma_digitos')
                                        <td class="text-right text-slate-500">{{ $fila['fraccion'] }}</td>
                                    @endif
                                    <td class="text-right font-semibold">{{ $dinero($fila['depreciacion']) }}</td>
                                    <td class="text-right">{{ $dinero($fila['acumulada']) }}</td>
                                    <td class="text-right">{{ $dinero($fila['valor_libros']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p @class(['mt-3 text-xs', 'text-emerald-600' => $cuadra, 'text-amber-700' => ! $cuadra])>
                    Verificación: suma de depreciaciones = {{ $dinero($total) }} {{ $cuadra ? '= P − S ✓' : '≠ P − S' }}
                </p>
            </section>
        @endforeach
    </div>

    {{-- Comparación --}}
    <section class="detalle-tarjeta">
        <div class="detalle-cabecera">
            <div>
                <h2 class="text-lg font-semibold text-noche-900">Comparación de métodos</h2>
                <p class="text-sm text-slate-500">La SDA deprecia más en los primeros años; la línea recta reparte igual cada año. Al final ambos llegan al salvamento.</p>
            </div>
            <p class="flex gap-4 text-xs text-slate-500">
                <span class="flex items-center gap-1.5"><span class="inline-block h-2 w-4 rounded bg-petroleo-600"></span> Línea recta</span>
                <span class="flex items-center gap-1.5"><span class="inline-block h-2 w-4 rounded bg-mostaza-400"></span> Suma de dígitos</span>
            </p>
        </div>
        <div class="overflow-x-auto">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th class="text-left">Año</th>
                        <th class="text-right whitespace-nowrap">Línea recta</th>
                        <th class="text-right">SDA</th>
                        <th class="text-right">Diferencia</th>
                        <th class="w-2/5 text-left whitespace-nowrap">Depreciación del año</th>
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    @foreach ($tablas['linea_recta'] as $i => $lr)
                        @php
                            $sd = $tablas['suma_digitos'][$i];
                            $resta = $sd['depreciacion'] - $lr['depreciacion'];
                        @endphp
                        <tr>
                            <td>{{ $lr['anio'] }}</td>
                            <td class="text-right">{{ $dinero($lr['depreciacion']) }}</td>
                            <td class="text-right">{{ $dinero($sd['depreciacion']) }}</td>
                            <td @class(['text-right font-medium', 'text-emerald-700' => round($resta, 2) > 0, 'text-red-700' => round($resta, 2) < 0, 'text-slate-400' => round($resta, 2) == 0])>
                                {{ $diferencia($resta) }}
                            </td>
                            <td>
                                <div class="space-y-1.5">
                                    <meter class="barra-medida barra-lineal" max="{{ $maximo }}" value="{{ $lr['depreciacion'] }}" aria-hidden="true"></meter>
                                    <meter class="barra-medida barra-digitos" max="{{ $maximo }}" value="{{ $sd['depreciacion'] }}" aria-hidden="true"></meter>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection