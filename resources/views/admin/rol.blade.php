@extends('admin.layout')
@section('titulo', $rol->nombre)
@section('panel')
    @php
        $puedeAgregar = Gate::allows('roles.asignar_permisos');
        $puedeRetirar = Gate::allows('roles.retirar_permisos');
        $hayCambiosDisponibles = ($puedeAgregar && $disponibles->isNotEmpty()) || ($puedeRetirar && $actuales->isNotEmpty());
    @endphp

    {{-- Resumen del rol --}}
    <section class="detalle-tarjeta mb-6">
        <div class="flex flex-wrap items-center gap-4">
            <span class="modulo-icono modulo-icono-grande"><x-icono nombre="escudo" class="h-6 w-6" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-xl font-bold text-noche-900">{{ $rol->nombre }}</h2>
                <p class="text-sm text-slate-500">Marca permisos para agregarlos o retirarlos. Antes de aplicar, el sistema muestra a quién afecta el cambio.</p>
            </div>
            <dl class="ficha-resumen">
                <div><dt>Usuarios asignados al rol</dt><dd>{{ $rol->usuarios_count }}</dd></div>
                <div><dt>Permisos</dt><dd>{{ $actuales->count() }}</dd></div>
            </dl>
        </div>
    </section>

    @if ($hayCambiosDisponibles)
        <form method="POST" action="{{ route('panel.preparar', $rol) }}">
            @csrf
    @endif
    <div class="grid items-start gap-6 lg:grid-cols-2">
        @foreach (['retirar' => ['Permisos concedidos', $actuales, $puedeRetirar], 'agregar' => ['Permisos disponibles', $disponibles, $puedeAgregar]] as $accion => [$titulo, $permisos, $editable])
            @continue($accion === 'agregar' && ! $editable)
            <section class="detalle-tarjeta">
                <div class="detalle-cabecera">
                    <div>
                        <h2 class="text-lg font-semibold text-noche-900">{{ $titulo }}</h2>
                        @if ($editable)
                            <p class="text-sm text-slate-500">{{ $accion === 'retirar' ? 'Selecciona los permisos que deseas retirar.' : 'Selecciona los permisos que deseas agregar.' }}</p>
                        @endif
                    </div>
                    <span class="chip-rol-tabla">{{ $permisos->count() }}</span>
                </div>
                @forelse ($permisos->groupBy(fn ($p) => str($p->codigo)->before('.')->toString()) as $modulo => $grupo)
                    <fieldset class="grupo-checks">
                        <legend>{{ ucfirst($modulo) }}</legend>
                        @foreach ($grupo as $permiso)
                            <label @class(['check-permiso', 'check-retirar' => $accion === 'retirar'])>
                                @if ($editable)
                                    <input type="checkbox" name="{{ $accion }}[]" value="{{ $permiso->id }}" @checked(in_array($permiso->id, (array) old($accion, [])))>
                                @endif
                                <span>
                                    <code>{{ $permiso->codigo }}</code>
                                    <span>{{ $permiso->nombre }}</span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                @empty
                    <p class="text-sm text-slate-500">Ningún permiso en esta lista.</p>
                @endforelse
                @foreach ($errors->get($accion.'.*') as $mensajes)
                    <p class="mt-2 text-sm text-red-600">{{ implode(' ', $mensajes) }}</p>
                @endforeach
            </section>
        @endforeach
    </div>
    @if ($hayCambiosDisponibles)
            <div class="barra-acciones">
                <p class="text-sm text-slate-600">Los cambios no se aplican hasta confirmarlos en la siguiente pantalla.</p>
                <x-boton>Revisar impacto</x-boton>
            </div>
        </form>
    @endif
@endsection