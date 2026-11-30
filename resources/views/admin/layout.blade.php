@extends('layouts.sistema')

@section('contenido')
    <nav aria-label="Administración" class="mb-6 flex flex-wrap gap-2">
        @can('usuarios.ver') <x-boton variante="secundario" :href="route('panel.usuarios')">Usuarios</x-boton> @endcan
        @can('usuarios.crear') <x-boton variante="secundario" :href="route('panel.crear')">Crear cuenta</x-boton> @endcan
        @can('roles.ver') <x-boton variante="secundario" :href="route('panel.roles')">Roles</x-boton> @endcan
        @can('permisos.ver') <x-boton variante="secundario" :href="route('panel.permisos')">Permisos</x-boton> @endcan
        @can('historial.ver') <x-boton variante="secundario" :href="route('panel.historial')">Historial</x-boton> @endcan
    </nav>
    @yield('panel')
@endsection
