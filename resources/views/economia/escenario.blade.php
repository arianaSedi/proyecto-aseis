@extends('layouts.sistema')

@section('titulo', $modulo === 'impuestos' ? 'Después de impuestos' : 'Reemplazo')

@section('contenido')
    @php
        $impuestos = $modulo === 'impuestos';
        $dinero = fn ($v) => (round($v, 2) < 0 ? '−$' : '$') . number_format(abs($v), 2);
        $numero = fn ($v) => (round($v, 2) < 0 ? '−' : '') . number_format(abs($v), 2);
        $metodos = ['linea_recta' => 'Línea recta', 'suma_digitos' => 'Suma de dígitos'];
    @endphp

    <x-encabezado-modulo :icono="$impuestos ? 'impuestos' : 'reemplazo'"
                         :titulo="$impuestos ? 'Flujo después de impuestos' : 'Vida económica del equipo'">
        <x-slot:descripcion>
            @if ($impuestos)
                UAI = I − C − D · Impuesto = máx(0, UAI × T) · UDI = UAI − Impuesto · FNE = UDI + D (+ salvamento − impuesto por venta en el último año).
            @else
                Para cada año posible de reemplazo se calcula el costo anual equivalente. El año con el menor costo es la vida económica del equipo.
            @endif
        </x-slot:descripcion>
    </x-encabezado-modulo>

    {{-- Parámetros --}}
    <form method="GET" action="{{ url()->current() }}" class="parametros mb-6">
        <div class="parametros-campos analysis-form">
            <label>Cotización
                <select name="cotizacion">
                    @foreach ($cotizaciones as $oferta)
                        <option value="{{ $oferta->codigo }}" @selected($seleccionada->codigo === $oferta->codigo)>
                            {{ $oferta->alternativa }} · {{ $oferta->codigo }} · {{ $oferta->proveedor }}
                        </option>
                    @endforeach
                </select>
            </label>
            <x-campo nombre="tmar" etiqueta="TMAR anual (%)" tipo="number" paso="0.0001" :max="$impuestos ? 1000 : 100"
                     :valor="request('tmar')" placeholder="10 (predeterminada)" />
            @if ($impuestos)
                <x-campo nombre="impuesto" etiqueta="Impuesto (%)" tipo="number" paso="0.0001" max="100"
                         :valor="request('impuesto')" placeholder="0 (predeterminado)" />
                <label>Método de depreciación
                    <select name="metodo">
                        <option value="linea_recta" @selected($metodo === 'linea_recta')>Línea recta</option>
                        <option value="suma_digitos" @selected($metodo === 'suma_digitos')>Suma de dígitos</option>
                    </select>
                </label>
            @else
                <x-campo nombre="costo_mantenimiento" etiqueta="Mantenimiento ($/año)" tipo="number" paso="0.01"
                         max="999999999999.99" :valor="request('costo_mantenimiento')" placeholder="Costo anual de la alternativa" />
                <x-campo nombre="incremento_mantenimiento" etiqueta="Incremento anual (%)" tipo="number" paso="0.0001"
                         max="100" :valor="request('incremento_mantenimiento')" placeholder="20 (predeterminado)" />
                <x-campo nombre="perdida_valor" etiqueta="Pérdida de valor (%)" tipo="number" paso="0.0001"
                         max="100" :valor="request('perdida_valor')" placeholder="30 (predeterminada)" />
            @endif
        </div>
        <div class="parametros-pie">
            <p class="text-xs text-slate-500">Deja un campo vacío para usar el valor predeterminado.</p>
            <x-boton>Calcular</x-boton>
        </div>
    </form>

    {{-- Resultados principales --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if ($impuestos)
            <x-indicador titulo="VPN antes de impuestos" :valor="$dinero($indicadoresAntes['vpn'])" />
            <x-indicador titulo="VPN después de impuestos" :valor="$dinero($indicadores['vpn'])"
                         :nota="'Efecto del impuesto: ' . $dinero($indicadores['vpn'] - $indicadoresAntes['vpn'])" />
            <x-indicador titulo="TIR después de impuestos" :valor="$indicadores['tir'] === null ? 'Indeterminada' : number_format($indicadores['tir'] * 100, 2).' %'" />
            <x-indicador titulo="CAUE después de impuestos" :valor="$dinero($indicadores['caue'])" nota="Negativo = beneficio anual" />
            <x-indicador titulo="TIR antes de impuestos" :valor="$indicadoresAntes['tir'] === null ? 'Indeterminada' : number_format($indicadoresAntes['tir'] * 100, 2).' %'" />
            <x-indicador titulo="CAUE antes de impuestos" :valor="$dinero($indicadoresAntes['caue'])" />
            <x-indicador titulo="Escudo fiscal acumulado" :valor="$dinero($escudoFiscalTotal)" />
            <x-indicador titulo="Resultado de evaluación" :valor="abs($indicadores['vpn']) < 0.005 ? 'Indiferente' : ($indicadores['vpn'] > 0 ? 'Rentable' : 'No rentable')" />
        @else
            @php
                $filaOptima = collect($tabla)->firstWhere('anio', $vidaEconomica);
                $caueAnio1 = $tabla[0]['caue'] ?? $caueMinimo;
            @endphp
            <x-indicador titulo="Año óptimo de reemplazo" :valor="'Año ' . $vidaEconomica" nota="Final del año con menor costo" />
            <x-indicador titulo="Costo anual mínimo (CAUE)" :valor="$dinero($caueMinimo)" nota="Costo anual equivalente en ese año" />
            <x-indicador titulo="Valor de mercado al reemplazar" :valor="$dinero($filaOptima['valor_mercado'] ?? 0)" :nota="'Al final del año ' . $vidaEconomica" />
            <x-indicador titulo="Ahorro frente al año 1" :valor="$dinero($caueAnio1 - $caueMinimo)" nota="Menor CAUE que reemplazar en el año 1" />
        @endif
    </div>

    {{-- Datos usados --}}
    {{-- INTERPRETACIÓN ECONÓMICA --}}
    @if ($modulo === 'impuestos')

        <div class="mt-6">
            <x-tarjeta titulo="Interpretación económica">

                @if (abs($indicadores['vpn']) < 0.005)

                    <p>
                        La inversión recupera el capital invertido y
                        alcanza aproximadamente la rentabilidad mínima
                        exigida por la TMAR.
                    </p>

                @elseif ($indicadores['vpn'] > 0)

                    <p>
                        La inversión es económicamente aceptable
                        después de impuestos, debido a que presenta
                        un VPN positivo de
                        <strong>
                            ${{ number_format($indicadores['vpn'], 2) }}
                        </strong>.
                    </p>

                @else

                    <p>
                        La inversión no alcanza la rentabilidad mínima
                        exigida por la TMAR, debido a que presenta
                        un VPN negativo de
                        <strong>
                            ${{ number_format($indicadores['vpn'], 2) }}
                        </strong>.
                    </p>

                @endif

                @if ($indicadores['tir'] !== null)

                    <p class="mt-2">

                        La TIR después de impuestos es de
                        <strong>
                            {{ number_format($indicadores['tir'] * 100, 2) }} %
                        </strong>,

                        @if (abs($indicadores['tir'] - $tmar) < 0.000001)
                            aproximadamente igual a la TMAR establecida.
                        @elseif ($indicadores['tir'] > $tmar)
                            superior a la TMAR establecida.
                        @else
                            inferior a la TMAR establecida.
                        @endif

                    </p>

                @endif

                <p class="mt-2">
                    La depreciación genera un ahorro acumulado de
                    impuestos de
                    <strong>
                        ${{ number_format($escudoFiscalTotal, 2) }}
                    </strong>,
                    denominado escudo fiscal, expresado sin descuento
                    al valor presente.
                </p>

                <p class="mt-2">
                    La disminución del VPN por efecto de los impuestos
                    es de
                    <strong>
                        ${{ number_format(
                            $indicadoresAntes['vpn'] - $indicadores['vpn'],
                            2
                        ) }}
                    </strong>.
                </p>

                <p class="mt-3 text-sm text-slate-500">
                    Los resultados dependen de los parámetros y
                    supuestos utilizados. Las tasas predeterminadas
                    corresponden a escenarios de simulación y no
                    constituyen una determinación tributaria oficial.
                </p>

            </x-tarjeta>
        </div>

    @endif

    <section class="detalle-tarjeta mb-6">
        <div class="detalle-cabecera">
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-wider text-petroleo-600 uppercase">Alternativa {{ $seleccionada->alternativa }} · Cotización {{ $seleccionada->codigo }}</p>
                <h2 class="mt-1 text-lg font-semibold text-noche-900">{{ $seleccionada->proveedor }}</h2>
                <p class="text-sm text-slate-500">{{ $seleccionada->fuente }}</p>
                @if ($seleccionada->condicion)
                    <p class="nota-condicion">{{ $seleccionada->condicion }}</p>
                @endif
            </div>
        </div>

        @if ($impuestos)
            <div class="grid gap-6 border-t border-fondo-100 pt-4 lg:grid-cols-2">
                <div>
                    <p class="resultado-subtitulo">Datos de la cotización</p>
                    <dl class="resultado-datos">
                        <div><dt>Inversión inicial</dt><dd>{{ $dinero($seleccionada->inversion) }}</dd></div>
                        <div><dt>Vida útil</dt><dd>{{ $seleccionada->vida_util }} años</dd></div>
                        <div><dt>Ingresos anuales</dt><dd>{{ $dinero($seleccionada->ingresos_anuales) }}</dd></div>
                        <div><dt>Costos anuales</dt><dd>{{ $dinero($seleccionada->costos_anuales) }}</dd></div>
                        <div><dt>Valor de salvamento</dt><dd>{{ $dinero($seleccionada->salvamento) }}</dd></div>
                    </dl>
                </div>
                <div>
                    <p class="resultado-subtitulo">Parámetros del cálculo</p>
                    <dl class="resultado-datos">
                        <div><dt>TMAR</dt><dd>{{ round($tmar * 100, 4) }} %<small>{{ $fuenteTmar }}</small></dd></div>
                        <div><dt>Impuesto</dt><dd>{{ round($tasaImpuesto * 100, 4) }} %<small>{{ $fuenteImpuesto }}</small></dd></div>
                        <div><dt>Depreciación</dt><dd>{{ $metodos[$metodo] ?? $metodo }}</dd></div>
                    </dl>
                </div>
            </div>
        @else
            <div class="border-t border-fondo-100 pt-4">
                <p class="resultado-subtitulo">Datos y parámetros del cálculo</p>
                <dl class="datos-seis">
                    <div><dt>Inversión inicial</dt><dd>{{ $dinero($seleccionada->inversion) }}</dd></div>
                    <div><dt>Vida útil</dt><dd>{{ $seleccionada->vida_util }} años</dd></div>
                    <div><dt>TMAR</dt><dd>{{ round($tmar * 100, 4) }} %<small>{{ $origenParametros['tmar'] }}</small></dd></div>
                    <div><dt>Mantenimiento inicial</dt><dd>{{ $dinero($mantenimiento) }}<small>{{ $origenParametros['mantenimiento'] }}</small></dd></div>
                    <div><dt>Incremento anual</dt><dd>{{ round($incremento * 100, 4) }} %<small>{{ $origenParametros['incremento'] }}</small></dd></div>
                    <div><dt>Pérdida de valor</dt><dd>{{ round($perdidaValor * 100, 4) }} %<small>{{ $origenParametros['perdidaValor'] }}</small></dd></div>
                </dl>
            </div>
        @endif
        <p class="mt-4 text-xs text-slate-500">{{ $supuestos }}</p>
    </section>

    {{-- Tabla anual --}}
    @php
        $columnas = $impuestos
            ? ['ingresos' => 'Ingresos', 'egresos' => 'Egresos', 'depreciacion' => 'Depreciación', 'uai' => 'UAI', 'impuesto' => 'Impuesto', 'udi' => 'UDI', 'escudo_fiscal' => 'Escudo fiscal', 'valor_libros' => 'Valor en libros', 'salvamento' => 'Salvamento', 'impuesto_salvamento' => 'Impuesto por venta', 'fne' => 'Flujo neto', 'valor_presente' => 'Valor presente']
            : ['mantenimiento' => 'Mantenimiento', 'valor_mercado' => 'Valor de mercado', 'vp_costos' => 'Costo presente', 'caue' => 'CAUE'];
        $sumaVp = $impuestos ? array_sum(array_column($tabla, 'valor_presente')) : 0;
        $maxCaue = $impuestos ? 0 : max(max(array_column($tabla, 'caue')), 0.01);
    @endphp
    <section class="detalle-tarjeta">
        <div class="detalle-cabecera">
            <div>
                <h2 class="text-lg font-semibold text-noche-900">{{ $impuestos ? 'Flujo anual en dólares' : 'Costos por año en dólares' }}</h2>
                <p class="text-sm text-slate-500">
                    {{ $impuestos ? 'El último año incluye el valor de salvamento.' : 'La fila resaltada es la vida económica: el año con el menor CAUE.' }}
                </p>
            </div>
            <a class="enlace-secundario" href="{{ request()->fullUrlWithQuery(['json' => 1]) }}">
                <x-icono nombre="documento" class="h-4 w-4" /> Ver cálculos en JSON
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th class="text-left">Año</th>
                        @foreach ($columnas as $titulo)
                            <th class="text-right whitespace-nowrap">{{ $titulo }}</th>
                        @endforeach
                        @unless ($impuestos)
                            <th class="w-1/4 text-left whitespace-nowrap">CAUE relativo</th>
                        @endunless
                    </tr>
                </thead>
                <tbody class="tabular-nums">
                    @foreach ($tabla as $fila)
                        <tr @class(['fila-optima' => ! $impuestos && (string) $fila['anio'] === (string) $vidaEconomica])>
                            <td class="font-semibold">{{ $fila['anio'] }}</td>
                            @foreach ($columnas as $clave => $titulo)
                                <td @class(['text-right', 'font-semibold' => in_array($clave, ['fne', 'caue'], true)])>{{ $numero($fila[$clave]) }}</td>
                            @endforeach
                            @unless ($impuestos)
                                <td>
                                    <meter @class(['barra-medida barra-caue', 'barra-caue-optima' => (string) $fila['anio'] === (string) $vidaEconomica])
                                           max="{{ $maxCaue }}" value="{{ $fila['caue'] }}" aria-hidden="true"></meter>
                                </td>
                            @endunless
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @unless ($impuestos)
            <div class="detalle-nota">
                <x-icono nombre="documento" class="mt-0.5 h-5 w-5 text-petroleo-600" />
                <p>
                    @if ((int) $vidaEconomica === (int) $seleccionada->vida_util)
                        El CAUE baja hasta el año {{ $vidaEconomica }}: conviene usar el equipo durante toda su vida útil antes de reemplazarlo.
                    @else
                        El CAUE es mínimo en el año {{ $vidaEconomica }} y después sube por el mantenimiento: conviene reemplazar el equipo al final de ese año.
                    @endif
                </p>
            </div>
        @endunless
        @if ($impuestos)
            <div class="detalle-nota">
                <x-icono nombre="documento" class="mt-0.5 h-5 w-5 text-petroleo-600" />
                <p>
                    VPN = −P + Σ VP = −{{ number_format($seleccionada->inversion, 2) }} + {{ number_format($sumaVp, 2) }}
                    = <strong>{{ $dinero($sumaVp - $seleccionada->inversion) }}</strong>
                </p>
            </div>
        @endif
    </section>
    {{-- RESUMEN DE FÓRMULAS --}}
    @if ($modulo === 'impuestos')

        <div class="mt-6">

            <x-tarjeta titulo="Fórmulas utilizadas">

                <div class="space-y-2 text-sm">

                    <p>
                        <strong>UAI:</strong>
                        Ingresos − Egresos − Depreciación.
                    </p>

                    <p>
                        <strong>Impuesto:</strong>
                        Máximo entre cero y UAI × Tasa de impuesto.
                    </p>

                    <p>
                        <strong>UDI:</strong>
                        UAI − Impuesto.
                    </p>

                    <p>
                        <strong>FNE:</strong>
                        UDI + Depreciación + Salvamento − Impuesto por venta.
                    </p>

                    <p>
                        <strong>Valor en libros:</strong>
                        Inversión inicial − Depreciación acumulada.
                    </p>

                    <p>
                        <strong>Escudo fiscal:</strong>
                        Impuesto sin depreciación − Impuesto con depreciación.
                    </p>

                    <p>
                        <strong>Valor presente:</strong>
                        FNE / (1 + TMAR)<sup>n</sup>.
                    </p>

                    <p>
                        <strong>VPN:</strong>
                        Suma de los valores presentes de los flujos
                        menos la inversión inicial.
                    </p>

                </div>

            </x-tarjeta>

        </div>

    @endif

@endsection