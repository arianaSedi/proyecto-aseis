@extends('admin.layout')
@section('titulo', $usuario->name)
@section('panel')
    @php
        $iniciales = \Illuminate\Support\Str::of($usuario->name)->explode(' ')->filter()->take(2)
            ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
        $totalPermisos = collect($origenes)->sum(fn ($grupos) => count($grupos));
    @endphp

    {{-- Ficha --}}
    <section class="detalle-tarjeta mb-6">
        <div class="flex flex-wrap items-center gap-4">
            <span class="avatar avatar-grande" aria-hidden="true">{{ $iniciales }}</span>
            <div class="min-w-0 flex-1">
                <h2 class="text-xl font-bold text-noche-900">{{ $usuario->name }}</h2>
                <p class="text-sm text-slate-500">{{ $usuario->email }}</p>
            </div>
            <dl class="ficha-resumen">
                <div><dt>Estado</dt><dd><x-insignia :color="$usuario->activa ? 'verde' : 'gris'">{{ $usuario->activa ? 'Activa' : 'Inactiva' }}</x-insignia></dd></div>
                <div><dt>Roles</dt><dd>{{ $usuario->roles->count() }}</dd></div>
                <div><dt>Permisos</dt><dd>{{ $totalPermisos }}</dd></div>
            </dl>
            @can('historial.ver')
                <x-boton variante="secundario" :href="route('panel.historial', ['entidad' => $usuario->getTable(), 'registro_id' => $usuario->id])">Ver historial</x-boton>
            @endcan
        </div>
        @can('usuarios.gestionar_estado')
            <details class="mt-4 border-t border-fondo-100 pt-4" @if ((string) old('version_acceso') === (string) $usuario->version_acceso) open @endif>
                <summary class="accion-tabla cursor-pointer">{{ $usuario->activa ? 'Desactivar cuenta' : 'Reactivar cuenta' }}</summary>
                <form method="POST" action="{{ route('panel.estado', $usuario) }}" class="mt-3 grid gap-3">
                    @csrf @method('PATCH')
                    <input type="hidden" name="activa" value="{{ $usuario->activa ? 0 : 1 }}">
                    <input type="hidden" name="version_acceso" value="{{ $usuario->version_acceso }}">
                    <p class="text-sm">
                        @if ($usuario->activa)
                            Al desactivar la cuenta de <strong>{{ $usuario->name }}</strong>, se cerrará su acceso en todos los navegadores.
                        @else
                            Al reactivar la cuenta de <strong>{{ $usuario->name }}</strong>, podrá iniciar una sesión nueva con sus permisos asignados.
                        @endif
                    </p>
                    <x-campo nombre="motivo" etiqueta="Motivo del cambio" required maxlength="500" />
                    <div><x-boton :variante="$usuario->activa ? 'peligro' : 'primario'">{{ $usuario->activa ? 'Confirmar desactivación' : 'Confirmar reactivación' }}</x-boton></div>
                </form>
            </details>
        @endcan
    </section>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        {{-- Roles --}}
        <section class="detalle-tarjeta">
            <h2 class="text-lg font-semibold text-noche-900">Roles actuales</h2>
            <p class="mb-3 text-sm text-slate-500">Cada rol concede un grupo de permisos.</p>
            <ul class="lista-roles">
                @forelse ($usuario->roles as $rol)
                    <li>
                        <span class="flex items-center gap-2 font-medium text-noche-900">
                            <x-icono nombre="escudo" class="h-4 w-4 text-petroleo-600" /> {{ $rol->nombre }}
                        </span>
                        @can('usuarios.retirar_roles')
                            <form method="POST" action="{{ route('panel.retirar', [$usuario, $rol]) }}">
                                @csrf @method('DELETE')
                                <button class="accion-tabla accion-peligro" aria-label="Retirar {{ $rol->nombre }}">Retirar</button>
                            </form>
                        @endcan
                    </li>
                @empty
                    <li class="text-slate-500">Sin roles</li>
                @endforelse
            </ul>

            @can('usuarios.asignar_roles')
                @if ($disponibles->isNotEmpty())
                    <form method="POST" action="{{ route('panel.asignar', $usuario) }}" class="mt-4 border-t border-fondo-100 pt-4">
                        @csrf
                        <label for="role_id" class="mb-1 block text-sm text-slate-600">Rol para asignar</label>
                        <div class="flex gap-2">
                            <select id="role_id" name="role_id" required class="min-w-0 flex-1 rounded-xl border border-fondo-300 bg-white px-3 py-2 text-sm focus:border-petroleo-500 focus:ring-2 focus:ring-petroleo-100 focus:outline-none">
                                <option value="">Selecciona un rol</option>
                                @foreach ($disponibles as $rol)
                                    <option value="{{ $rol->id }}" @selected(old('role_id') == $rol->id)>{{ $rol->nombre }}</option>
                                @endforeach
                            </select>
                            <x-boton>Asignar</x-boton>
                        </div>
                        @error('role_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </form>
                @endif
            @endcan
        </section>

        {{-- Permisos efectivos --}}
        <section class="detalle-tarjeta lg:col-span-2">
            <h2 class="text-lg font-semibold text-noche-900">Permisos efectivos</h2>
            <p class="mb-3 text-sm text-slate-500">Lo que esta cuenta puede hacer, y qué rol se lo concede.</p>
            @forelse ($origenes as $modulo => $grupos)
                <div class="grupo-permisos">
                    <h3>{{ ucfirst($modulo) }}</h3>
                    <dl>
                        @foreach ($grupos as $grupo)
                            <div>
                                <dt>
                                    <code>{{ $grupo->first()['permiso']->codigo }}</code>
                                    <span>{{ $grupo->first()['permiso']->nombre }}</span>
                                </dt>
                                <dd>Concedido por {{ $grupo->pluck('rol')->implode(', ') }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            @empty
                <p class="text-sm text-slate-500">Esta cuenta carece de permisos efectivos.</p>
            @endforelse
        </section>
    </div>
@endsection
