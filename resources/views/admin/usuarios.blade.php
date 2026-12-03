@extends('admin.layout')
@section('titulo', 'Usuarios')
@section('panel')
    <section class="detalle-tarjeta">
        <div class="detalle-cabecera">
            <div>
                <h2 class="text-lg font-semibold text-noche-900">Cuentas de ASEIS</h2>
                <p class="text-sm text-slate-500">Abre la ficha de una persona para asignar o retirar roles.</p>
            </div>
            @can('usuarios.crear')
                <x-boton :href="route('panel.crear')">+ Crear cuenta</x-boton>
            @endcan
        </div>

        <form method="GET" action="{{ route('panel.usuarios') }}" class="mb-4 flex flex-wrap items-center gap-2" role="search">
            <label for="buscar" class="sr-only">Buscar por nombre o correo</label>
            <div class="buscador-campo">
                <x-icono nombre="buscar" class="h-5 w-5 text-slate-400" />
                <input id="buscar" name="buscar" value="{{ $buscar }}" maxlength="255" placeholder="Buscar por nombre o correo">
            </div>
            <x-boton>Buscar</x-boton>
            @if ($buscar !== '')
                <x-boton variante="secundario" :href="route('panel.usuarios')">Limpiar</x-boton>
            @endif
        </form>
        @error('buscar')
            <p class="mb-3 text-sm text-red-600">{{ $message }}</p>
        @enderror

        <div class="overflow-x-auto">
            <table class="tabla-datos">
                <thead>
                    <tr>
                        <th class="text-left">Nombre</th>
                        <th class="text-left">Correo</th>
                        <th class="text-left">Estado</th>
                        <th class="text-left">Roles</th>
                        <th class="text-right"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $usuario)
                        @php
                            $iniciales = \Illuminate\Support\Str::of($usuario->name)->explode(' ')->filter()->take(2)
                                ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
                            $nombresRoles = $usuario->roles->pluck('nombre')->sort();
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('panel.usuario', $usuario) }}" class="flex items-center gap-3 font-semibold text-noche-900 hover:text-petroleo-600">
                                    <span class="avatar avatar-chico" aria-hidden="true">{{ $iniciales }}</span>
                                    {{ $usuario->name }}
                                </a>
                            </td>
                            <td class="text-slate-600">{{ $usuario->email }}</td>
                            <td><x-insignia :color="$usuario->activa ? 'verde' : 'gris'">{{ $usuario->activa ? 'Activa' : 'Inactiva' }}</x-insignia></td>
                            <td>
                                @if ($nombresRoles->isEmpty())
                                    <span class="chip-rol-tabla chip-sin-rol">Sin roles</span>
                                @else
                                    <span class="flex flex-wrap gap-1">
                                        @foreach ($nombresRoles as $nombreRol)
                                            <span class="chip-rol-tabla">{{ $nombreRol }}</span>
                                        @endforeach
                                    </span>
                                @endif
                            </td>
                            <td class="text-right">
                                <a href="{{ route('panel.usuario', $usuario) }}" class="accion-tabla">Ver ficha →</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">No se encontraron usuarios.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $usuarios->links() }}</div>
    </section>
@endsection
