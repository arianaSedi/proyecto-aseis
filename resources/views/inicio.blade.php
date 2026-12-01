@extends('layouts.sistema')

@section('titulo', 'Inicio')

@section('contenido')
    <section class="overview mb-8">
        <div class="overview-copy">
            <p class="overline"><span></span> {{ $modulos ? 'Ingeniería económica' : 'ASEIS' }}</p>
            <h2>Panel de inversión</h2>
            <p>Compara las alternativas de maquinaria para personalización y evalúa su viabilidad económica.</p>
            @if (isset($modulos['economia.evaluacion']))
                <a class="hero-action" href="{{ route('economia.evaluacion') }}">Evaluar alternativas <span aria-hidden="true">↗</span></a>
            @elseif (isset($modulos['alternativas.index']))
                <a class="hero-action" href="{{ route('alternativas.index') }}">Ver alternativas <span aria-hidden="true">↗</span></a>
            @elseif (auth()->guest())
                <a class="hero-action" href="{{ route('login') }}">Iniciar sesión <span aria-hidden="true">↗</span></a>
            @endif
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

    @if ($indicadores)
        <h2 class="section-title">Inversiones registradas</h2>
        <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <x-indicador titulo="Alternativas" :valor="$indicadores['alternativas']" :href="route('alternativas.index')" />
            <x-indicador titulo="Cotizaciones" :valor="$indicadores['cotizaciones']" color="mostaza" :href="route('alternativas.index')" />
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
                        <p class="text-sm font-semibold text-slate-500">Alternativa {{ $alternativa->codigo }}</p>
                        <h3 class="mb-3 text-lg font-semibold">
                            <a href="{{ route('alternativas.show', $alternativa) }}" class="hover:underline">{{ $alternativa->nombre }}</a>
                        </h3>
                        <div class="quote-scroll">
                            <table class="w-full text-sm">
                                <thead class="bg-fondo-100 text-slate-600">
                                    <tr>
                                        <th scope="col" class="px-3 py-2 text-left">Cotización</th>
                                        <th scope="col" class="px-3 py-2 text-left">Equipo y proveedor</th>
                                        <th scope="col" class="px-3 py-2 text-right">Inversión</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($alternativa->cotizaciones as $cotizacion)
                                        <tr class="align-top">
                                            <td class="px-3 py-2 font-semibold">{{ $cotizacion->codigo }}</td>
                                            <td class="px-3 py-2">
                                                {{ $cotizacion->descripcion }}
                                                <span class="block text-xs text-slate-500">{{ $cotizacion->proveedor }}</span>
                                            </td>
                                            <td class="px-3 py-2 text-right">${{ number_format($cotizacion->monto, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <p class="mb-8">Todavía no hay cotizaciones registradas.</p>
        @endif
    @endif

    @php($modulosDisponibles = $modulos + \App\Support\NavegacionContable::modulos())
    @if ($modulosDisponibles)
        <h2 class="section-title">Módulos</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($modulosDisponibles as $ruta => [$nombre, $icono, $descripcion])
                <a href="{{ route($ruta) }}" class="rounded-2xl bg-white p-5 shadow transition hover:shadow-md hover:ring-2 hover:ring-slate-300">
                    <p class="font-semibold">{{ $nombre }}</p>
                    <p class="mt-1 text-sm text-slate-600">{{ $descripcion }}</p>
                </a>
            @endforeach
        </div>
    @elseif (auth()->check() && ! Gate::any(['usuarios.ver', 'usuarios.crear', 'roles.ver', 'permisos.ver', 'historial.ver']))
        <x-tarjeta titulo="Sesión iniciada">
            {{ auth()->user()->name }}, tu cuenta aún no tiene módulos disponibles. Solicita acceso a la persona que administra ASEIS.
        </x-tarjeta>
    @endif
@endsection
