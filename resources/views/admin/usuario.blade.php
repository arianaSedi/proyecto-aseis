@extends('admin.layout')
@section('titulo', $usuario->name)
@section('panel')
    <div class="space-y-6">
        <x-tarjeta titulo="Roles actuales" :subtitulo="$usuario->email">
            <ul class="divide-y divide-slate-100">
                @forelse ($usuario->roles as $rol)
                    <li class="flex items-center justify-between gap-3 py-2">
                        <span>{{ $rol->nombre }}</span>
                        @can('usuarios.retirar_roles')
                            <form method="POST" action="{{ route('panel.retirar', [$usuario, $rol]) }}">
                                @csrf @method('DELETE')
                                <x-boton variante="peligro" aria-label="Retirar {{ $rol->nombre }}">Retirar</x-boton>
                            </form>
                        @endcan
                    </li>
                @empty <li>Sin roles</li> @endforelse
            </ul>
            @can('usuarios.asignar_roles')
                @if ($disponibles->isNotEmpty())
                    <form method="POST" action="{{ route('panel.asignar', $usuario) }}" class="mt-4 flex flex-wrap items-end gap-3">
                        @csrf
                        <label class="block text-sm">Rol para asignar
                            <select name="role_id" required class="mt-1 block rounded-xl border border-fondo-300 bg-white px-3 py-2">
                                <option value="">Selecciona un rol</option>
                                @foreach ($disponibles as $rol)
                                    <option value="{{ $rol->id }}" @selected(old('role_id') == $rol->id)>{{ $rol->nombre }}</option>
                                @endforeach
                            </select>
                            @error('role_id') <span class="text-red-600">{{ $message }}</span> @enderror
                        </label>
                        <x-boton>Asignar rol</x-boton>
                    </form>
                @endif
            @endcan
        </x-tarjeta>
        <x-tarjeta titulo="Permisos efectivos">
            @forelse ($origenes as $modulo => $grupos)
                <h3 class="mt-4 font-semibold text-petroleo-700">{{ ucfirst($modulo) }}</h3>
                <dl class="divide-y divide-slate-100 text-sm">
                    @foreach ($grupos as $grupo)
                        <div class="grid gap-1 py-2 sm:grid-cols-2">
                            <dt><span class="font-semibold">{{ $grupo->first()['permiso']->codigo }}</span> · {{ $grupo->first()['permiso']->nombre }}</dt>
                            <dd>Concedido por {{ $grupo->pluck('rol')->implode(', ') }}</dd>
                        </div>
                    @endforeach
                </dl>
            @empty <p>Esta cuenta carece de permisos efectivos.</p> @endforelse
        </x-tarjeta>
    </div>
@endsection
