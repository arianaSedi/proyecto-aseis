@extends('admin.layout')
@section('titulo', $rol->nombre)
@section('panel')
    <form method="POST" action="{{ route('panel.preparar', $rol) }}" class="space-y-6">
        @csrf
        <p class="text-sm text-slate-600">Usuarios asignados al rol: {{ $rol->usuarios_count }}</p>
        @foreach (['retirar' => ['Permisos concedidos', $actuales, 'roles.retirar_permisos'], 'agregar' => ['Permisos disponibles', $disponibles, 'roles.asignar_permisos']] as $accion => [$titulo, $permisos, $capacidad])
            @continue($accion === 'agregar' && ! auth()->user()->can($capacidad))
            <x-tarjeta :titulo="$titulo">
                @can($capacidad)
                    <p class="text-sm text-slate-600">{{ $accion === 'retirar' ? 'Selecciona los permisos que deseas retirar.' : 'Selecciona los permisos que deseas agregar.' }}</p>
                @endcan
                @forelse ($permisos->groupBy(fn ($p) => str($p->codigo)->before('.')->toString()) as $modulo => $grupo)
                    <fieldset class="mt-4 space-y-1 text-sm">
                        <legend class="font-semibold text-petroleo-700">{{ ucfirst($modulo) }}</legend>
                        @foreach ($grupo as $permiso)
                            <label class="flex items-center gap-2 py-1">
                                @can($capacidad)
                                    <input type="checkbox" name="{{ $accion }}[]" value="{{ $permiso->id }}" @checked(in_array($permiso->id, (array) old($accion, [])))>
                                @endcan
                                {{ $permiso->codigo }} · {{ $permiso->nombre }}
                            </label>
                        @endforeach
                    </fieldset>
                @empty <p class="mt-2 text-sm">Ningún permiso en esta lista.</p> @endforelse
                @foreach ($errors->get($accion.'.*') as $mensajes)
                    <p class="text-sm text-red-600">{{ implode(' ', $mensajes) }}</p>
                @endforeach
            </x-tarjeta>
        @endforeach
        @canany(['roles.asignar_permisos', 'roles.retirar_permisos'])
            <x-boton>Revisar impacto</x-boton>
        @endcanany
    </form>
@endsection
