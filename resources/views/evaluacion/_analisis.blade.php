
{{-- ANÁLISIS INCREMENTAL --}}
<div class="mt-6 mb-6">

    <x-tarjeta
        titulo="Análisis incremental de la inversión"
        subtitulo="Comparación económica entre cotizaciones de una misma alternativa">

        <p class="mb-4 text-sm text-slate-600">
            {{ $supuestosIncremental ?? '' }}
        </p>

        @forelse ($incrementales ?? [] as $comparacion)

            @php
                $inc = $comparacion['resultado'];
            @endphp

            <div class="mb-6 rounded-xl border border-slate-200 p-4">

                <h3 class="mb-3 text-lg font-bold">
                    Alternativa {{ $comparacion['alternativa'] }}:
                    {{ $inc['cotizacion_menor'] }}
                    vs.
                    {{ $inc['cotizacion_mayor'] }}
                </h3>

                @if (!$inc['aplicable'])

                    <p class="text-sm text-amber-700">
                        {{ $inc['motivo'] }}
                    </p>

                @else

                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">

                        <x-indicador
                            titulo="Inversión adicional"
                            :valor="$dinero($inc['inversion_incremental'])"
                        />

                        <x-indicador
                            titulo="VPN incremental"
                            :valor="$dinero($inc['vpn_incremental'])"
                        />

                        <x-indicador
                            titulo="TIR incremental"
                            :valor="$pct($inc['tir_incremental'])"
                        />

                        <x-indicador
                            titulo="Resultado preliminar"
                            :valor="$inc['recomendada']"
                        />

                    </div>

                    <div class="mt-4 overflow-x-auto">

                        <table class="w-full text-sm">

                            <thead class="bg-fondo-100 text-slate-600">

                                <tr>
                                    <th class="px-3 py-2 text-left">
                                        Concepto
                                    </th>

                                    <th class="px-3 py-2 text-right">
                                        {{ $inc['cotizacion_menor'] }}
                                    </th>

                                    <th class="px-3 py-2 text-right">
                                        {{ $inc['cotizacion_mayor'] }}
                                    </th>
                                </tr>

                            </thead>

                            <tbody class="divide-y divide-slate-100">

                                <tr>
                                    <td class="px-3 py-2">
                                        Inversión inicial
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($inc['inversion_menor']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($inc['inversion_mayor']) }}
                                    </td>
                                </tr>

                                <tr>
                                    <td class="px-3 py-2">VPN</td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($inc['vpn_menor']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($inc['vpn_mayor']) }}
                                    </td>
                                </tr>

                            </tbody>

                        </table>

                    </div>

                    <h4 class="mt-5 mb-2 font-semibold">
                        Flujos de efectivo incrementales
                    </h4>

                    <div class="overflow-x-auto">

                        <table class="w-full text-sm">

                            <thead class="bg-fondo-100 text-slate-600">
                                <tr>
                                    <th class="px-3 py-2 text-left">
                                        Año
                                    </th>

                                    <th class="px-3 py-2 text-right">
                                        Flujo incremental
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100">

                                @foreach ($inc['flujos_incrementales'] as $anio => $flujo)

                                    <tr>
                                        <td class="px-3 py-2">
                                            {{ $anio }}
                                        </td>

                                        <td class="px-3 py-2 text-right">
                                            {{ $dinero($flujo) }}
                                        </td>
                                    </tr>

                                @endforeach

                            </tbody>

                        </table>

                    </div>

                    <div class="mt-4 rounded-xl bg-slate-50 p-4">

                        <p class="font-semibold">
                            Interpretación económica
                        </p>

                        <p class="mt-2 text-sm text-slate-600">
                            {{ $inc['interpretacion'] }}
                        </p>

                        <p class="mt-2 text-sm">
                            TMAR utilizada:
                            <strong>{{ $pct($inc['tmar']) }}</strong>.
                        </p>

                        @if ($inc['tir_incremental'] === null)

                            <p class="mt-2 text-sm text-slate-500">
                                La TIR incremental no es determinable
                                mediante el método convencional.
                                La comparación se realiza mediante
                                el VPN incremental.
                            </p>

                        @endif

                    </div>

                @endif

            </div>

        @empty

            <p class="text-sm text-slate-500">
                Se necesitan al menos dos cotizaciones comparables
                de una misma alternativa.
            </p>

        @endforelse

    </x-tarjeta>

</div>

{{-- ANÁLISIS DE SENSIBILIDAD --}}
<div class="mt-6 mb-6">

    <x-tarjeta
        titulo="Análisis de sensibilidad"
        subtitulo="Evaluación de la rentabilidad ante cambios en las condiciones económicas">

        <p class="mb-4 text-sm text-slate-600">
            {{ $supuestosSensibilidad ?? '' }}
        </p>

        <div class="mb-5 overflow-x-auto">

            <table class="w-full text-sm">

                <thead class="bg-fondo-100 text-slate-600">
                    <tr>
                        <th class="px-3 py-2 text-left">
                            Variable
                        </th>
                        <th class="px-3 py-2">Pesimista</th>
                        <th class="px-3 py-2">Base</th>
                        <th class="px-3 py-2">Optimista</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-slate-100">

                    <tr>
                        <td class="px-3 py-2">Ingresos</td>
                        <td class="px-3 py-2 text-center">−20 %</td>
                        <td class="px-3 py-2 text-center">Original</td>
                        <td class="px-3 py-2 text-center">+20 %</td>
                    </tr>

                    <tr>
                        <td class="px-3 py-2">Costos</td>
                        <td class="px-3 py-2 text-center">+20 %</td>
                        <td class="px-3 py-2 text-center">Original</td>
                        <td class="px-3 py-2 text-center">−20 %</td>
                    </tr>

                    <tr>
                        <td class="px-3 py-2">TMAR</td>

                        @for ($i = 0; $i < 3; $i++)
                            <td class="px-3 py-2 text-center">
                                {{ $pct($tmar) }}
                            </td>
                        @endfor

                    </tr>

                </tbody>

            </table>

        </div>

        @forelse ($sensibilidad ?? [] as $analisis)

            <div class="mb-6 rounded-xl border border-slate-200 p-4">

                <h3 class="text-lg font-bold">
                    Alternativa {{ $analisis['alternativa'] }}
                    · {{ $analisis['codigo'] }}
                </h3>

                <p class="mb-4 text-sm text-slate-500">
                    {{ $analisis['proveedor'] }}
                </p>

                {{-- Tabla de escenarios --}}

                <div class="overflow-x-auto">

                    <table class="w-full whitespace-nowrap text-sm">

                        <thead class="bg-fondo-100 text-slate-600">

                            <tr>
                                <th class="px-3 py-2">Escenario</th>
                                <th class="px-3 py-2">Ingresos</th>
                                <th class="px-3 py-2">Costos</th>
                                <th class="px-3 py-2">FNE</th>
                                <th class="px-3 py-2">VPN</th>
                                <th class="px-3 py-2">TIR</th>
                                <th class="px-3 py-2">CAUE</th>
                                <th class="px-3 py-2">B/C</th>
                                <th class="px-3 py-2">Resultado</th>
                            </tr>

                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            @foreach ($analisis['escenarios'] as $escenario)

                                <tr>

                                    <td class="px-3 py-2 font-semibold">
                                        {{ $escenario['escenario'] }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($escenario['ingresos']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($escenario['costos']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($escenario['fne']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right font-semibold">
                                        {{ $dinero($escenario['vpn']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $pct($escenario['tir']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($escenario['caue']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $escenario['bc'] === null
                                            ? '—'
                                            : number_format($escenario['bc'], 4) }}
                                    </td>

                                    <td class="px-3 py-2 text-center">

                                        <x-insignia :color="$escenario['vpn'] >= 0 ? 'verde' : 'rojo'">

                                            {{ $escenario['vpn'] >= 0
                                                ? 'Aceptable'
                                                : 'No aceptable' }}

                                        </x-insignia>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                {{-- Gráfica de sensibilidad --}}

                @php
                    $maxSensibilidad = max(
                        collect($analisis['escenarios'])
                            ->map(fn ($e) => abs($e['vpn']))
                            ->max(),
                        0.01
                    );
                @endphp

                <h4 class="mt-5 mb-3 font-semibold">
                    VPN por escenario
                </h4>

                <div class="space-y-3">

                    @foreach ($analisis['escenarios'] as $escenario)

                        <div class="flex items-center gap-3 text-sm">

                            <span class="w-24 font-medium">
                                {{ $escenario['escenario'] }}
                            </span>

                            <meter
                                class="barra-medida barra-vpn {{ $escenario['vpn'] >= 0 ? 'barra-vpn-positivo' : 'barra-vpn-negativo' }}"
                                min="0"
                                max="{{ $maxSensibilidad }}"
                                value="{{ abs($escenario['vpn']) }}"
                            ></meter>

                            <span class="w-28 text-right font-medium">
                                {{ $dinero($escenario['vpn']) }}
                            </span>

                        </div>

                    @endforeach

                </div>

                {{-- Sensibilidad de la TMAR --}}

                <h4 class="mt-6 mb-3 font-semibold">
                    Sensibilidad ante cambios en la TMAR
                </h4>

                <div class="overflow-x-auto">

                    <table class="w-full text-sm">

                        <thead class="bg-fondo-100 text-slate-600">
                            <tr>
                                <th class="px-3 py-2">TMAR</th>
                                <th class="px-3 py-2">VPN</th>
                                <th class="px-3 py-2">TIR</th>
                                <th class="px-3 py-2">CAUE</th>
                                <th class="px-3 py-2">B/C</th>
                                <th class="px-3 py-2">Resultado</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">

                            @foreach ($analisis['tasas'] as $tasa)

                                <tr>

                                    <td class="px-3 py-2 text-center">
                                        {{ $pct($tasa['tmar']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($tasa['vpn']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $pct($tasa['tir']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $dinero($tasa['caue']) }}
                                    </td>

                                    <td class="px-3 py-2 text-right">
                                        {{ $tasa['bc'] === null
                                            ? '—'
                                            : number_format($tasa['bc'], 4) }}
                                    </td>

                                    <td class="px-3 py-2 text-center">

                                        <x-insignia :color="$tasa['vpn'] >= 0 ? 'verde' : 'rojo'">

                                            {{ $tasa['vpn'] >= 0
                                                ? 'Aceptable'
                                                : 'No aceptable' }}

                                        </x-insignia>

                                    </td>

                                </tr>

                            @endforeach

                        </tbody>

                    </table>

                </div>

                {{-- Interpretación de sensibilidad --}}

                @php

                    $aceptables = collect($analisis['escenarios'])
                        ->filter(fn ($e) => $e['vpn'] >= 0)
                        ->count();

                @endphp

                <div class="mt-5 rounded-xl bg-slate-50 p-4">

                    <p class="font-semibold">
                        Interpretación de sensibilidad
                    </p>

                    <p class="mt-2 text-sm text-slate-600">

                        @if ($aceptables === 3)

                            La cotización mantiene su aceptabilidad
                            económica en los tres escenarios analizados.

                        @elseif ($aceptables === 0)

                            La cotización no alcanza la rentabilidad
                            mínima requerida en ninguno de los
                            escenarios analizados.

                        @else

                            La cotización es sensible a los cambios
                            en ingresos y costos. Resulta aceptable
                            en {{ $aceptables }} de los tres escenarios.

                        @endif

                    </p>

                </div>

            </div>

        @empty

            <p class="text-sm text-slate-500">
                No hay cotizaciones disponibles para el análisis.
            </p>

        @endforelse

        <p class="mt-4 text-xs text-slate-500">
            Las variaciones utilizadas son supuestos de simulación
            académica y no constituyen proyecciones confirmadas
            por ASEIS.
        </p>

    </x-tarjeta>

</div>

{{-- CONSULTA DE RESULTADOS --}}

<div class="mt-4 mb-6">

    <a
        class="text-blue-600 underline"
        href="{{ request()->fullUrlWithQuery(['json' => 1]) }}"
        target="_blank"
        rel="noopener"
    >
        Consultar todos los cálculos económicos en JSON
    </a>

</div>
