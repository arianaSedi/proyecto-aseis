@extends('layouts.sistema')

@section('titulo', 'Inicio')

@section('contenido')
    <section class="overview">
        <div class="overview-copy">
            <p class="overline"><span></span> Ingeniería económica</p>
            <h2>Panel de inversión</h2>
            <p>Compara las alternativas de maquinaria para personalización y evalúa su viabilidad económica.</p>
            <a class="hero-action" href="{{ route('economia.evaluacion') }}">Evaluar alternativas <span aria-hidden="true">↗</span></a>
        </div>
        <div class="hero-art" aria-hidden="true">
            <svg viewBox="0 0 300 190" fill="none">
                <g stroke="#668dc0" opacity=".45"><path d="M0 135l145-76 150 76-145 76z M0 107l150 77 145-76 M38 155l145-77 M77 175l145-77 M38 116l150 77"/></g>
                @foreach ([[35,118,24],[96,78,52],[157,34,85]] as [$x,$y,$h])
                    <g transform="translate({{ $x }},{{ $y }})">
                        <path d="M0 0l34 18v{{ $h }}L0 {{ $h }}z" fill="#0285fc"/>
                        <path d="M34 18L68 0v{{ $h }}l-34 18z" fill="#1769b9"/>
                        <path d="M0 0l34-18L68 0 34 18z" fill="#bfe5ef"/>
                    </g>
                @endforeach
            </svg>
        </div>
    </section>
    <h2 class="section-title">Resumen del Bloque A</h2>
    @php
        $enlace = fn (string $real, string $maqueta) => Route::has($real) ? route($real) : (Route::has($maqueta) ? route($maqueta) : null);
    @endphp
    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-indicador titulo="Alternativas" valor="2" nota="A: prensa DTF · B: sublimación"
                     :href="$enlace('alternativas.index', 'maqueta.alternativas')" />
        <x-indicador titulo="Cotizaciones" valor="4" nota="Dos por alternativa" color="mostaza"
                     :href="$enlace('alternativas.index', 'maqueta.alternativas')" />
        <x-indicador titulo="Menor inversión" valor="$395.00" nota="A2 · ACOSA, San Miguel"
                     :href="$enlace('economia.evaluacion', 'maqueta.evaluacion')" />
        <x-indicador titulo="Mayor inversión" valor="$1,472.22" nota="B2 · Varios proveedores" color="noche"
                     :href="$enlace('economia.evaluacion', 'maqueta.evaluacion')" />
    </div>

    <h2 class="section-title">Cotizaciones por alternativa</h2>
    <p class="case-note">ASEIS encarga 330 camisas al año a $6.00 por unidad. Estas son las opciones de compra del Bloque A.</p>
    {{-- Alternativas y cotizaciones (Bloque A) --}}
    @php
        $alternativasBloqueA = [
            [
                'codigo' => 'A',
                'nombre' => 'Prensa térmica para camisas con DTF',
                'cotizaciones' => [
                    ['A1', 'Prensa térmica Colormaker 32 × 45 cm', 'Soluciones Centroamérica', 450.00],
                    ['A2', 'Prensa plana SB05 38 × 38 cm', 'ACOSA, San Miguel', 395.00],
                ],
            ],
            [
                'codigo' => 'B',
                'nombre' => 'Equipo para sublimación multiproducto',
                'cotizaciones' => [
                    ['B1', 'Combo sublimación 10 en 1 con Epson F170', 'Soluciones Centroamérica', 1119.00],
                    ['B2', 'Prensa 8 en 1 + Epson F170 + prensa de lapiceros + horno', 'Varios proveedores', 1472.22],
                ],
            ],
        ];
    @endphp

    <div class="mb-8 grid gap-6 lg:grid-cols-2">
        @foreach ($alternativasBloqueA as $alt)
            <div class="rounded-2xl bg-white p-6 shadow">
                <p class="text-sm font-semibold text-slate-500">Alternativa {{ $alt['codigo'] }}</p>
                <h2 class="mb-3 text-lg font-semibold">{{ $alt['nombre'] }}</h2>
                <div class="quote-scroll"><table class="w-full text-sm">
                    <thead class="bg-fondo-100 text-slate-600">
                        <tr>
                            <th class="px-3 py-2 text-left">Cotización</th>
                            <th class="px-3 py-2 text-left">Equipo y proveedor</th>
                            <th class="px-3 py-2 text-right">Inversión</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($alt['cotizaciones'] as [$codigo, $equipo, $proveedor, $monto])
                            <tr class="align-top">
                                <td class="px-3 py-2 font-semibold">{{ $codigo }}</td>
                                <td class="px-3 py-2">
                                    {{ $equipo }}
                                    <span class="block text-xs text-slate-500">{{ $proveedor }}</span>
                                </td>
                                <td class="px-3 py-2 text-right">${{ number_format($monto, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table></div>
            </div>
        @endforeach
    </div>
    <p class="-mt-5 mb-8 text-xs text-slate-500">
        Fuente: Bloque A, información recopilada de la ASEIS (23/11/2026). Precios por reconfirmar con cotización escrita.
    </p>

    @php
        $modulos = [
            ['Matemática financiera', 'economia.matematica', 'Interés simple y compuesto, valor presente y futuro, anualidades y tasa efectiva.'],
            ['Alternativas', 'alternativas.index', 'Registro de las alternativas de inversión y sus cotizaciones.'],
            ['Evaluación económica', 'economia.evaluacion', 'VPN, TIR, CAUE, B/C y comparación de alternativas.'],
            ['Depreciación', 'economia.depreciacion', 'Línea recta y suma de dígitos, con tablas por año.'],
            ['Después de impuestos', 'economia.impuestos', 'Flujo UAI → impuesto → UDI → FNE de cada alternativa.'],
            ['Reemplazo', 'economia.reemplazo', 'Comparación del equipo actual contra el equipo nuevo.'],
        ];
    @endphp

    <h2 class="mb-3 text-lg font-semibold">Módulos</h2>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($modulos as [$nombre, $ruta, $descripcion])
            @if (Route::has($ruta))
                <a href="{{ route($ruta) }}" class="rounded-2xl bg-white p-5 shadow transition hover:shadow-md hover:ring-2 hover:ring-slate-300">
                    <p class="font-semibold">{{ $nombre }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $descripcion }}</p>
                </a>
            @else
                <div class="rounded-2xl bg-white/60 p-5 shadow-sm">
                    <p class="font-semibold text-slate-400">{{ $nombre }} <span class="ml-1 text-xs uppercase">pronto</span></p>
                    <p class="mt-1 text-sm text-slate-400">{{ $descripcion }}</p>
                </div>
            @endif
        @endforeach
    </div>
@endsection
