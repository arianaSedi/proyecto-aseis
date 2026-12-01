@extends('layouts.sistema')

@section('contenido')
    @php
        $pestanas = [
            ['usuarios.ver', 'panel.usuarios', ['panel.usuarios', 'panel.usuario'], 'Usuarios', 'usuarios'],
            ['usuarios.crear', 'panel.crear', ['panel.crear'], 'Crear cuenta', 'usuario-mas'],
            ['roles.ver', 'panel.roles', ['panel.roles', 'panel.rol', 'panel.impacto'], 'Roles', 'escudo'],
            ['permisos.ver', 'panel.permisos', ['panel.permisos'], 'Permisos', 'llave'],
            ['historial.ver', 'panel.historial', ['panel.historial'], 'Historial', 'reloj'],
        ];
    @endphp

    <nav aria-label="Administración" class="panel-pestanas mb-6">
        @foreach ($pestanas as [$permiso, $ruta, $activas, $nombre, $icono])
            @can($permiso)
                <a href="{{ route($ruta) }}" @if (request()->routeIs(...$activas)) aria-current="page" @endif>
                    <x-icono :nombre="$icono" class="h-4 w-4" />
                    {{ $nombre }}
                </a>
            @endcan
        @endforeach
    </nav>

    @yield('panel')
@endsection