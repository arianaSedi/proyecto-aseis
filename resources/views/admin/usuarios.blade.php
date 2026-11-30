@extends('admin.layout')
@section('titulo', 'Usuarios')
@section('panel')
    <x-tarjeta>
        <form method="GET" action="{{ route('panel.usuarios') }}" class="mb-6 flex flex-wrap items-end gap-3">
            <x-campo nombre="buscar" etiqueta="Buscar por nombre o correo" :valor="$buscar" maxlength="255" class="min-w-0 flex-1" />
            <x-boton>Buscar</x-boton>
            @if ($buscar !== '') <a href="{{ route('panel.usuarios') }}" class="text-sm text-petroleo-700 underline">Limpiar</a> @endif
        </form>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-fondo-100"><tr><th class="p-3">Nombre</th><th class="p-3">Correo</th><th class="p-3">Roles</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($usuarios as $usuario)
                        <tr>
                            <td class="p-3"><a class="font-semibold text-petroleo-700 underline" href="{{ route('panel.usuario', $usuario) }}">{{ $usuario->name }}</a></td>
                            <td class="p-3">{{ $usuario->email }}</td>
                            <td class="p-3">{{ $usuario->roles->pluck('nombre')->sort()->implode(', ') ?: 'Sin roles' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="p-3">No se encontraron usuarios.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $usuarios->links() }}
    </x-tarjeta>
@endsection
