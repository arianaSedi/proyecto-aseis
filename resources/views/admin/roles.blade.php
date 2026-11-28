@extends('admin.layout')
@section('titulo', 'Roles')
@section('panel')
    <x-tarjeta>
        <table class="w-full text-left text-sm">
            <thead class="bg-fondo-100"><tr><th class="p-3">Rol</th><th class="p-3">Usuarios asignados</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($roles as $rol)
                    <tr><td class="p-3"><a class="font-semibold text-petroleo-700 underline" href="{{ route('panel.rol', $rol) }}">{{ $rol->nombre }}</a></td><td class="p-3">{{ $rol->usuarios_count }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </x-tarjeta>
@endsection
