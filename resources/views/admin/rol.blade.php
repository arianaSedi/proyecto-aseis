@extends('admin.layout')
@section('titulo', $rol->nombre)
@section('panel')
    @php
        $puedeAgregar = Gate::allows('roles.asignar_permisos');
        $puedeRetirar = Gate::allows('roles.retirar_permisos');
        $hayCambiosDisponibles = ($puedeAgregar && $disponibles->isNotEmpty()) || ($puedeRetirar && $actuales->isNotEmpty());
    @endphp
    @if ($hayCambiosDisponibles)
        <form method="POST" action="{{ route('panel.preparar', $rol) }}">
            @csrf
    @endif
    <div class="space-y-6">
        <p class="text-sm text-slate-600">Usuarios asignados al rol: {{ $rol->usuarios_count }}</p>
        @foreach (['retirar' => ['Permisos concedidos', $actuales, $puedeRetirar], 'agregar' => ['Permisos disponibles', $disponibles, $puedeAgregar]] as $accion => [$titulo, $permisos, $editable])
            @continue($accion === 'agregar' && ! $editable)
            <x-tarjeta :titulo="$titulo">
                @if ($editable)
                    <p class="text-sm text-slate-600">{{ $accion === 'retirar' ? 'Selecciona los permisos que deseas retirar.' : 'Selecciona los permisos que deseas agregar.' }}</p>
                @endif
                @forelse ($permisos->groupBy(fn ($p) => str($p->codigo)->before('.')->toString()) as $modulo => $grupo)
                    <fieldset class="mt-4 space-y-1 text-sm">
                        <legend class="font-semibold text-petroleo-700">{{ ucfirst($modulo) }}</legend>
                        @foreach ($grupo as $permiso)
                            <label class="flex items-center gap-2 py-1">
                                @if ($editable)
                                    <input type="checkbox" name="{{ $accion }}[]" value="{{ $permiso->id }}" @checked(in_array($permiso->id, (array) old($accion, [])))>
                                @endif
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
        @if ($hayCambiosDisponibles)
            <x-boton>Revisar impacto</x-boton>
        @endif
    </div>
    @if ($hayCambiosDisponibles)
        </form>
    @endif
@endsection
