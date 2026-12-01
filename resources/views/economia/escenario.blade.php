@extends('layouts.sistema')

@section('titulo', $modulo === 'impuestos' ? 'Después de impuestos' : 'Reemplazo')

@section('contenido')

    {{-- FORMULARIO DE EVALUACIÓN --}}
    <h2 class="section-title">
        {{ $modulo === 'impuestos' ? 'Flujo después de impuestos' : 'Vida económica del equipo' }}
    </h2>

    <form method="GET" action="{{ url()->current() }}" class="analysis-form">

        <label>Cotización
            <select name="cotizacion">
                @foreach ($cotizaciones as $oferta)
                    <option value="{{ $oferta->codigo }}"
                        @selected($seleccionada->codigo === $oferta->codigo)>
                        {{ $oferta->alternativa }} · {{ $oferta->codigo }} · {{ $oferta->proveedor }}
                    </option>
                @endforeach
            </select>
        </label>

        <x-campo
            nombre="tmar"
            etiqueta="TMAR anual (%)"
            tipo="number"
            paso="0.0001"
            :max="$modulo === 'impuestos' ? 1000 : 100"
            :valor="request('tmar')"
            placeholder="10 (predeterminada)"
        />

        @if ($modulo === 'impuestos')

            <x-campo
                nombre="impuesto"
                etiqueta="Impuesto (%)"
                tipo="number"
                paso="0.0001"
                max="100"
                :valor="request('impuesto')"
                placeholder="0 (predeterminado)"
            />

            <label>Método de depreciación
                <select name="metodo">

                    <option value="linea_recta"
                        @selected($metodo === 'linea_recta')>
                        Línea recta
                    </option>

                    <option value="suma_digitos"
                        @selected($metodo === 'suma_digitos')>
                        Suma de dígitos
                    </option>

                </select>
            </label>

        @else

            <x-campo
                nombre="costo_mantenimiento"
                etiqueta="Mantenimiento inicial ($/año)"
                tipo="number"
                paso="0.01"
                max="999999999999.99"
                :valor="request('costo_mantenimiento')"
                placeholder="Costo anual de la alternativa"
            />

            <x-campo
                nombre="incremento_mantenimiento"
                etiqueta="Incremento anual del mantenimiento (%)"
                tipo="number"
                paso="0.0001"
                max="100"
                :valor="request('incremento_mantenimiento')"
                placeholder="20 (predeterminado)"
            />

            <x-campo
                nombre="perdida_valor"
                etiqueta="Pérdida de valor anual (%)"
                tipo="number"
                paso="0.0001"
                max="100"
                :valor="request('perdida_valor')"
                placeholder="30 (predeterminada)"
            />

        @endif

        <x-boton>Calcular</x-boton>

    </form>

    {{-- INDICADORES ECONÓMICOS --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2">

        @if ($modulo === 'impuestos')

            <x-indicador
                titulo="VPN antes de impuestos"
                :valor="'$'.number_format($indicadoresAntes['vpn'], 2)"
            />

            <x-indicador
                titulo="VPN después de impuestos"
                :valor="'$'.number_format($indicadores['vpn'], 2)"
            />

            <x-indicador
                titulo="TIR antes de impuestos"
                :valor="$indicadoresAntes['tir'] === null
                    ? 'Indeterminada'
                    : number_format($indicadoresAntes['tir'] * 100, 2).' %'"
            />

            <x-indicador
                titulo="TIR después de impuestos"
                :valor="$indicadores['tir'] === null
                    ? 'Indeterminada'
                    : number_format($indicadores['tir'] * 100, 2).' %'"
            />

            <x-indicador
                titulo="CAUE antes de impuestos"
                :valor="'$'.number_format($indicadoresAntes['caue'], 2)"
            />

            <x-indicador
                titulo="CAUE después de impuestos"
                :valor="'$'.number_format($indicadores['caue'], 2)"
            />

            <x-indicador
                titulo="Escudo fiscal acumulado"
                :valor="'$'.number_format($escudoFiscalTotal, 2)"
            />

            <x-indicador
                titulo="Resultado de evaluación"
                :valor="abs($indicadores['vpn']) < 0.005
                    ? 'Indiferente'
                    : ($indicadores['vpn'] > 0
                        ? 'Rentable'
                        : 'No rentable')"
            />

        @else

            <x-indicador
                titulo="Año óptimo de reemplazo"
                :valor="$vidaEconomica"
            />

            <x-indicador
                titulo="Costo anual equivalente mínimo"
                :valor="'$'.number_format($caueMinimo, 2)"
            />

        @endif

    </div>

    {{-- INFORMACIÓN DE LA COTIZACIÓN --}}
    <x-tarjeta :titulo="'Alternativa '.$seleccionada->alternativa.' · Cotización '.$seleccionada->codigo">

        <p>
            {{ $seleccionada->proveedor }} ·
            {{ $seleccionada->fuente }} ·
            {{ $seleccionada->condicion }}
        </p>

        <p>
            Inversión de ${{ number_format($seleccionada->inversion, 2) }}
            durante {{ $seleccionada->vida_util }} años.
        </p>

        <p>{{ $supuestos }}</p>

        @if ($modulo === 'impuestos')

            <p>
                TMAR {{ round($tmar * 100, 4) }} %
                ({{ $fuenteTmar }}).
                Impuesto {{ round($tasaImpuesto * 100, 4) }} %
                ({{ $fuenteImpuesto }}).
            </p>

            <p>
                Ingresos anuales
                ${{ number_format($seleccionada->ingresos_anuales, 2) }},
                costos anuales
                ${{ number_format($seleccionada->costos_anuales, 2) }}
                y salvamento
                ${{ number_format($seleccionada->salvamento, 2) }}.
            </p>

            <p>
                Método de depreciación:
                {{ $metodo === 'linea_recta'
                    ? 'Línea recta'
                    : 'Suma de dígitos de los años' }}.
            </p>

            <p>
                TIR después de impuestos:
                {{ $indicadores['tir'] === null
                    ? 'Indeterminada'
                    : number_format($indicadores['tir'] * 100, 2).' %' }}.
                CAUE:
                ${{ number_format($indicadores['caue'], 2) }}.
            </p>

        @else

            <p>
                TMAR {{ round($tmar * 100, 4) }} %
                ({{ $origenParametros['tmar'] }}).

                Mantenimiento inicial
                ${{ number_format($mantenimiento, 2) }}
                ({{ $origenParametros['mantenimiento'] }}),

                incremento
                {{ round($incremento * 100, 4) }} %
                ({{ $origenParametros['incremento'] }})

                y pérdida de valor
                {{ round($perdidaValor * 100, 4) }} %
                ({{ $origenParametros['perdidaValor'] }}).
            </p>

            <p>
                Vida económica estimada de {{ $vidaEconomica }} años
                con un CAUE mínimo de
                ${{ number_format($caueMinimo, 2) }}.
            </p>

        @endif

    </x-tarjeta>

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

    {{-- COLUMNAS DINÁMICAS --}}
    @php

        $columnas = $modulo === 'impuestos'
            ? [
                'ingresos' => 'Ingresos',
                'egresos' => 'Egresos',
                'depreciacion' => 'Depreciación',
                'uai' => 'UAI',
                'impuesto' => 'Impuesto',
                'udi' => 'UDI',
                'escudo_fiscal' => 'Escudo fiscal',
                'valor_libros' => 'Valor en libros',
                'salvamento' => 'Salvamento',
                'impuesto_salvamento' => 'Impuesto por venta',
                'fne' => 'Flujo neto',
                'valor_presente' => 'Valor presente',
            ]
            : [
                'mantenimiento' => 'Mantenimiento',
                'valor_mercado' => 'Valor de mercado',
                'vp_costos' => 'Costo presente',
                'caue' => 'CAUE',
            ];

    @endphp

    {{-- TABLA DE RESULTADOS --}}
    <h2 class="section-title mt-6">
        {{ $modulo === 'impuestos'
            ? 'Flujo anual en dólares'
            : 'Costos por año en dólares' }}
    </h2>

    <div class="analysis-table overflow-x-auto">

        <table class="w-full whitespace-nowrap text-sm">

            <thead>

                <tr>

                    <th class="px-3 py-2">Año</th>

                    @foreach ($columnas as $titulo)

                        <th class="px-3 py-2">
                            {{ $titulo }}
                        </th>

                    @endforeach

                </tr>

            </thead>

            <tbody>

                @foreach ($tabla as $fila)

                    <tr>

                        <th scope="row" class="px-3 py-2">
                            {{ $fila['anio'] }}
                        </th>

                        @foreach ($columnas as $clave => $titulo)

                            <td class="px-3 py-2 text-right">
                                {{ number_format($fila[$clave], 2) }}
                            </td>

                        @endforeach

                    </tr>

                @endforeach

            </tbody>

        </table>

    </div>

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

    {{-- CONSULTA DE RESULTADOS EN JSON --}}
    <a class="mt-3 inline-block underline"
       href="{{ request()->fullUrlWithQuery(['json' => 1]) }}">

        Consultar todos los cálculos en JSON

    </a>

@endsection