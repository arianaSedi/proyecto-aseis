@extends('admin.layout')
@section('titulo', 'Catálogo de permisos')
@section('panel')
    <x-tarjeta>
        @foreach ($permisos->groupBy(fn ($p) => str($p->codigo)->before('.')->toString()) as $modulo => $grupo)
            <h2 class="mt-4 font-semibold text-petroleo-700">{{ ucfirst($modulo) }}</h2>
            <ul class="divide-y divide-slate-100 text-sm">
                @foreach ($grupo as $permiso)
                    <li class="py-2">{{ $permiso->codigo }} · {{ $permiso->nombre }}</li>
                @endforeach
            </ul>
        @endforeach
    </x-tarjeta>
@endsection
