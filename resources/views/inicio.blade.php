@extends('layouts.sistema')

@section('titulo', 'Inicio')

@section('contenido')
    @php
        $usuario = auth()->user();
        $fecha = now('America/El_Salvador')->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY');

        // Orden recomendado para explicar el caso: datos, cálculos y decisión
        $ruta = [
            ['alternativas.index', 'Alternativas', 'Cotizaciones y evidencias', 'alternativas'],
            ['economia.matematica', 'Matemática financiera', 'Tasas y factores', 'matematica'],
            ['economia.depreciacion', 'Depreciación', 'Línea recta y SDA', 'depreciacion'],
            ['economia.evaluacion', 'Evaluación', 'VPN, TIR, CAUE y B/C', 'evaluacion'],
            ['economia.impuestos', 'Después de impuestos', 'Flujo neto efectivo', 'impuestos'],
            ['economia.reemplazo', 'Reemplazo', 'Vida económica', 'reemplazo'],
        ];
        $ruta = array_values(array_filter($ruta, fn ($paso) => isset($modulos[$paso[0]])));
    @endphp

    {{-- Bienvenida --}}
    <section class="overview mb-8">
        <div class="overview-copy">
            @if ($usuario)
                <h2>Hola, {{ \Illuminate\Support\Str::of($usuario->name)->before(' ') }}</h2>
                <p>Compara las alternativas de maquinaria para personalización y evalúa su viabilidad económica con datos verificados.</p>
            @else
                <h2>Decisión de inversión con base contable</h2>
                <p>ASEIS integra el registro contable de la empresa con la evaluación económica de sus alternativas de inversión.</p>
            @endif

            <div class="mt-5 flex flex-wrap gap-3">
                @if (isset($modulos['economia.evaluacion']))
                    <a class="hero-action" href="{{ route('economia.evaluacion') }}">Evaluar alternativas <span aria-hidden="true">↗</span></a>
                @elseif (isset($modulos['alternativas.index']))
                    <a class="hero-action" href="{{ route('alternativas.index') }}">Ver alternativas <span aria-hidden="true">↗</span></a>
                @elseif (auth()->guest())
                    <a class="hero-action" href="{{ route('login') }}">Iniciar sesión <span aria-hidden="true"></span></a>
                @endif
                @if (isset($modulos['alternativas.index']) && isset($modulos['economia.evaluacion']))
                    <a class="hero-action hero-action-sec" href="{{ route('alternativas.index') }}">Ver cotizaciones</a>
                @endif
            </div>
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

    {{-- Portada pública --}}
    @guest
        <h2 class="section-title">Qué hace ASEIS</h2>
        <div class="mb-8 grid gap-4 md:grid-cols-3">
            @foreach ([
                ['contabilidad', 'Registro contable', 'Libro diario, mayor, hoja de trabajo y estados financieros del periodo.'],
                ['evaluacion', 'Evaluación de alternativas', 'VPN, TIR, CAUE y relación beneficio/costo calculados a partir de cotizaciones reales.'],
                ['escudo', 'Trazabilidad', 'Cada cifra se vincula con su evidencia y cada cambio queda en el historial.'],
            ] as [$icono, $titulo, $texto])
                <div class="modulo-tarjeta">
                    <span class="modulo-icono"><x-icono :nombre="$icono" /></span>
                    <h3 class="mt-4 font-semibold">{{ $titulo }}</h3>
                    <span class="mt-1 block text-sm text-slate-600">{{ $texto }}</span>
                </div>
            @endforeach
        </div>
    @endguest

    {{-- Ruta de análisis --}}
    @if (count($ruta) > 1)
        <h2 class="section-title">Ruta de análisis</h2>
        <p class="case-note">Sigue este orden para explicar el caso: de las cotizaciones a la decisión.</p>
        <ol class="ruta-analisis mb-8">
            @foreach ($ruta as $i => [$destino, $nombre, $detalle, $icono])
                <li>
                    <a href="{{ route($destino) }}">
                        <span class="ruta-numero">{{ $i + 1 }}</span>
                        <span class="min-w-0">
                            <span class="block font-semibold text-noche-900">{{ $nombre }}</span>
                            <span class="block text-xs text-slate-500">{{ $detalle }}</span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ol>
    @endif

    {{-- Indicadores --}}
    @if ($indicadores)
        <h2 class="section-title">Inversiones registradas</h2>
        <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-indicador titulo="Alternativas" :valor="$indicadores['alternativas']" nota="Opciones de inversión comparadas" :href="route('alternativas.index')" />
            <x-indicador titulo="Cotizaciones" :valor="$indicadores['cotizaciones']" nota="Ofertas de proveedores con evidencia" color="mostaza" :href="route('alternativas.index')" />
            @foreach (['menor' => 'Menor inversión', 'mayor' => 'Mayor inversión'] as $clave => $titulo)
                @if ($oferta = $indicadores[$clave])
                    <x-indicador :titulo="$titulo" :valor="'$'.number_format($oferta->monto, 2)"
                                 :nota="$oferta->codigo.' · '.$oferta->proveedor.' · '.(\App\Models\Cotizacion::TIPOS_FUENTE[$oferta->tipo_fuente] ?? $oferta->tipo_fuente)"
                                 :href="route('alternativas.show', $oferta->alternativa_id)" />
                @endif
            @endforeach
        </div>

        @if ($indicadores['resumen']->isNotEmpty())
            <h2 class="section-title">Cotizaciones por alternativa</h2>
            <div class="mb-8 grid gap-6 lg:grid-cols-2">
                @foreach ($indicadores['resumen'] as $alternativa)
                    <div class="min-w-0 rounded-2xl bg-white p-6 shadow">
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <x-insignia color="azul">Alternativa {{ $alternativa->codigo }}</x-insignia>
                                <h3 class="mt-2 text-lg font-semibold">
                                    <a href="{{ route('alternativas.show', $alternativa) }}" class="hover:text-petroleo-600">{{ $alternativa->nombre }}</a>
                                </h3>
                            </div>
                            <a href="{{ route('alternativas.show', $alternativa) }}" class="shrink-0 text-sm font-medium text-petroleo-600 hover:underline">Ver detalle</a>
                        </div>
                        <div class="quote-scroll">
                            <table class="tabla-datos">
                                <thead>
                                    <tr>
                                        <th scope="col" class="text-left">Cotización</th>
                                        <th scope="col" class="text-left">Equipo y proveedor</th>
                                        <th scope="col" class="text-right">Inversión</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($alternativa->cotizaciones as $cotizacion)
                                        <tr class="align-top">
                                            <td class="font-semibold">{{ $cotizacion->codigo }}</td>
                                            <td>
                                                {{ $cotizacion->descripcion }}
                                                <span class="block text-xs text-slate-500">{{ $cotizacion->proveedor }}</span>
                                            </td>
                                            <td class="text-right font-medium">${{ number_format($cotizacion->monto, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <x-tarjeta class="mb-8">Todavía no hay cotizaciones registradas.</x-tarjeta>
        @endif
    @endif

    {{-- Módulos --}}
    @php($modulosDisponibles = $modulos + \App\Support\NavegacionContable::modulos())
    @if ($modulosDisponibles)
        <h2 class="section-title">Módulos</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($modulosDisponibles as $destino => [$nombre, $icono, $descripcion])
                <a href="{{ route($destino) }}" class="modulo-tarjeta group">
                    <span class="flex items-start justify-between">
                        <span class="modulo-icono"><x-icono :nombre="$icono" /></span>
                        <x-icono nombre="flecha" class="h-5 w-5 text-slate-300 transition group-hover:translate-x-1 group-hover:text-petroleo-600" />
                    </span>
                    <span class="mt-4 block font-semibold">{{ $nombre }}</span>
                    <span class="mt-1 block text-sm text-slate-600">{{ $descripcion }}</span>
                </a>
            @endforeach
        </div>
    @elseif (auth()->check() && ! Gate::any(['usuarios.ver', 'usuarios.crear', 'roles.ver', 'permisos.ver', 'historial.ver']))
        <x-tarjeta titulo="Sesión iniciada">
            {{ auth()->user()->name }}, tu cuenta aún no tiene módulos disponibles. Solicita acceso a la persona que administra ASEIS.
        </x-tarjeta>
    @endif
@endsection