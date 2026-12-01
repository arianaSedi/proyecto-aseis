@extends('admin.layout')
@section('titulo', 'Roles')
@section('panel')
    @php
        $descripciones = [
            'administrador' => 'Gestiona cuentas, roles y permisos, y puede consultar el historial.',
            'encargado_registro' => 'Registra y edita alternativas y cotizaciones con su evidencia.',
            'evaluador_economico' => 'Consulta las ofertas y ejecuta los cálculos económicos.',
        ];
    @endphp

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $rol)
            <a href="{{ route('panel.rol', $rol) }}" class="modulo-tarjeta group">
                <span class="flex items-start justify-between">
                    <span class="modulo-icono"><x-icono nombre="escudo" /></span>
                    <x-icono nombre="flecha" class="h-5 w-5 text-slate-300 transition group-hover:translate-x-1 group-hover:text-petroleo-600" />
                </span>
                <span class="mt-4 block text-lg font-semibold text-noche-900">{{ $rol->nombre }}</span>
                <span class="mt-1 block text-sm text-slate-600">{{ $rol->descripcion ?: ($descripciones[$rol->codigo] ?? 'Rol personalizado.') }}</span>
                <span class="mt-4 flex gap-4 border-t border-fondo-100 pt-3 text-sm">
                    <span><strong class="text-noche-900">{{ $rol->usuarios_count }}</strong> <span class="text-slate-500">{{ $rol->usuarios_count === 1 ? 'usuario' : 'usuarios' }}</span></span>
                    <span><strong class="text-noche-900">{{ $rol->permisos()->count() }}</strong> <span class="text-slate-500">permisos</span></span>
                </span>
            </a>
        @endforeach
    </div>
@endsection