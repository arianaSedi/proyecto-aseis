@extends('layouts.sistema')

@section('titulo', 'Inicio')

@section('contenido')
    <div class="mb-8 rounded-2xl bg-white p-6 shadow">
        <h2 class="text-2xl font-bold">Aplicación de apoyo a la decisión de inversión</h2>
        <p class="mt-2 max-w-3xl text-slate-600">
            Asociación de Estudiantes de Ingeniería de Sistemas (ASEIS). La aplicación integra el registro contable y
            el sistema de costos con las técnicas de evaluación de Ingeniería Económica para recomendar la alternativa
            de inversión más viable.
        </p>
    </div>

    <div class="mb-8 grid gap-4 md:grid-cols-2">
        <x-tarjeta titulo="Organización">Asociación de estudiantes, sin fines de lucro.</x-tarjeta>
        <x-tarjeta titulo="Decisión de inversión">Compra de maquinaria de personalización.</x-tarjeta>
    </div>

    @if ($indicadores)
        <h2 class="mb-3 text-lg font-semibold">Inversiones registradas</h2>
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
        @unless ($indicadores['cotizaciones'])
            <p class="mb-8">Todavía no hay cotizaciones registradas.</p>
        @endunless
    @endif

    @if ($modulos)
        <h2 class="mb-3 text-lg font-semibold">Módulos</h2>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($modulos as $ruta => [$nombre, $icono, $descripcion])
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
