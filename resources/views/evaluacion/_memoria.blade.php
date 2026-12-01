@php
    $pa = fn (float $i, int $n) => $i == 0 ? $n : ((1 + $i) ** $n - 1) / ($i * (1 + $i) ** $n);
    $pf = fn (float $i, int $n) => 1 / (1 + $i) ** $n;
    $af = fn (float $i, int $n) => $i == 0 ? 1 / $n : $i / ((1 + $i) ** $n - 1);
    $n4 = fn ($v) => number_format($v, 4);
    $n2 = fn ($v) => number_format($v, 2);
    $d = fn ($v) => (round($v, 2) < 0 ? '−$' : '$') . number_format(abs($v), 2);
@endphp

<section class="detalle-tarjeta">
    <div class="detalle-cabecera">
        <div>
            <h2 class="text-lg font-semibold text-noche-900">Memoria de cálculo</h2>
            <p class="text-sm text-slate-500">Cálculo paso a paso con factores de tabla para la verificación cruzada contra el cálculo manual.</p>
        </div>
    </div>
    <div class="space-y-3">
        @foreach ($resultados as $r)
            @php
                $i = $tmar;
                $n = (int) $r->vida_util;
                $P = (float) $r->inversion;
                $S = (float) $r->salvamento;
                $I = (float) $r->ingresos_anuales;
                $C = (float) $r->costos_anuales;

                $fPA = $pa($i, $n);
                $fPF = $pf($i, $n);
                $fAP = 1 / $fPA;
                $fAF = $af($i, $n);

                // Recalculo con factores para comparar con el resultado del sistema
                $vpnManual = -$P + ($I - $C) * $fPA + $S * $fPF;
                $caueManual = $P * $fAP - $S * $fAF + $C - $I;
                $vpnEnTir = $r->tir === null ? null : -$P + ($I - $C) * $pa($r->tir, $n) + $S * $pf($r->tir, $n);

                $okVpn = abs($vpnManual - $r->vpn) < 0.01;
                $okCaue = abs($caueManual - $r->caue) < 0.01;
            @endphp

            <details class="memoria">
                <summary>
                    <span class="alt-cotizacion-codigo">{{ $r->codigo }}</span>
                    <span class="memoria-titulo" title="{{ $r->nombre }}">{{ $r->nombre }}</span>
                    <span @class(['ev-estado', 'ev-estado-si' => $okVpn && $okCaue, 'ev-estado-revisar' => ! ($okVpn && $okCaue)])>
                        {{ $okVpn && $okCaue ? 'Verificado ✓' : 'Revisar' }}
                    </span>
                    <x-icono nombre="flecha" class="memoria-flecha h-4 w-4" />
                </summary>

                <div class="memoria-cuerpo">
                    {{-- Datos y factores --}}
                    <dl class="memoria-datos">
                        <div><dt>P</dt><dd>${{ $n2($P) }}</dd></div>
                        <div><dt>S</dt><dd>${{ $n2($S) }}</dd></div>
                        <div><dt>I</dt><dd>${{ $n2($I) }}</dd></div>
                        <div><dt>C</dt><dd>${{ $n2($C) }}</dd></div>
                        <div><dt>n</dt><dd>{{ $n }}</dd></div>
                        <div><dt>i</dt><dd>{{ $n2($i * 100) }} %</dd></div>
                    </dl>
                    <p class="memoria-factores">
                        (P/A, i, n) = {{ $n4($fPA) }} · (P/F, i, n) = {{ $n4($fPF) }} ·
                        (A/P, i, n) = {{ $n4($fAP) }} · (A/F, i, n) = {{ $n4($fAF) }}
                    </p>

                    <div class="memoria-grid">
                        {{-- VPN --}}
                        <div class="memoria-bloque">
                            <p class="memoria-indicador">VPN</p>
                            <p class="memoria-formula">VPN = −P + (I − C)(P/A, i, n) + S(P/F, i, n)</p>
                            <p>= −{{ $n2($P) }} + ({{ $n2($I) }} − {{ $n2($C) }})({{ $n4($fPA) }}) + {{ $n2($S) }}({{ $n4($fPF) }})</p>
                            <p>= <strong>{{ $d($vpnManual) }}</strong></p>
                            <p @class(['memoria-control', 'text-emerald-600' => $okVpn, 'text-amber-700' => ! $okVpn])>
                                Sistema: {{ $d($r->vpn) }} {{ $okVpn ? '✓ coincide' : '≠ revisar' }}
                            </p>
                        </div>

                        {{-- CAUE --}}
                        <div class="memoria-bloque">
                            <p class="memoria-indicador">CAUE</p>
                            <p class="memoria-formula">CAUE = P(A/P, i, n) − S(A/F, i, n) + C − I</p>
                            <p>= {{ $n2($P) }}({{ $n4($fAP) }}) − {{ $n2($S) }}({{ $n4($fAF) }}) + {{ $n2($C) }} − {{ $n2($I) }}</p>
                            <p>= <strong>{{ $d($caueManual) }}</strong></p>
                            <p @class(['memoria-control', 'text-emerald-600' => $okCaue, 'text-amber-700' => ! $okCaue])>
                                Sistema: {{ $d($r->caue) }} {{ $okCaue ? '✓ coincide' : '≠ revisar' }}
                            </p>
                        </div>

                        {{-- TIR --}}
                        <div class="memoria-bloque">
                            <p class="memoria-indicador">TIR</p>
                            <p class="memoria-formula">0 = −P + (I − C)(P/A, TIR, n) + S(P/F, TIR, n)</p>
                            @if ($r->tir === null)
                                <p>No existe TIR: el flujo no cambia de signo.</p>
                            @else
                                <p>TIR = <strong>{{ $n2($r->tir * 100) }} %</strong></p>
                                <p class="memoria-control text-slate-500">Comprobación: VPN calculado a la TIR = {{ $d($vpnEnTir) }} (≈ 0)</p>
                            @endif
                        </div>

                        {{-- B/C y recuperacion --}}
                        <div class="memoria-bloque">
                            <p class="memoria-indicador">Relación B/C y recuperación simple</p>
                            <p class="memoria-formula">B/C = VP(beneficios) / VP(costos)</p>
                            <p>B/C del sistema = <strong>{{ $r->bc === null ? '—' : number_format($r->bc, 4) }}</strong></p>
                            <p class="memoria-formula mt-2">Recuperación = P / (I − C)</p>
                            <p>
                                = {{ $n2($P) }} / {{ $n2($I - $C) }} =
                                <strong>{{ $r->recuperacion === null ? '—' : $n2($r->recuperacion) . ' años' }}</strong>
                            </p>
                        </div>
                    </div>
                </div>
            </details>
        @endforeach
    </div>
</section>