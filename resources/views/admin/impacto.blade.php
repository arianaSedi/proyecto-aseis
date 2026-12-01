@extends('admin.layout')
@section('titulo', 'Revisar impacto')
@section('panel')
    <section class="detalle-tarjeta mb-6">
        <div class="flex flex-wrap items-center gap-4">
            <span class="modulo-icono modulo-icono-grande"><x-icono nombre="alerta" class="h-6 w-6" /></span>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold tracking-wider text-petroleo-600 uppercase">Revisar impacto</p>
                <h2 class="text-xl font-bold text-noche-900">{{ $rol->nombre }}</h2>
                <p class="text-sm text-slate-500">Revisa a quién afecta el cambio antes de confirmarlo.</p>
            </div>
            <dl class="ficha-resumen">
                <div><dt>Usuarios asignados al rol</dt><dd>{{ $impacto['usuarios'] }}</dd></div>
                <div><dt>Se agregan</dt><dd class="ficha-mas">{{ count($impacto['agregar']) }}</dd></div>
                <div><dt>Se retiran</dt><dd class="ficha-menos">{{ count($impacto['retirar']) }}</dd></div>
            </dl>
        </div>
    </section>

    <div class="mb-6 grid items-start gap-6 lg:grid-cols-2">
        <section class="detalle-tarjeta">
            <h3 class="mb-3 font-semibold text-noche-900">Permisos que se agregarán</h3>
            <ul class="lista-impacto">
                @forelse ($impacto['agregar'] as $p)
                    <li class="impacto-agregar"><code>{{ $p['codigo'] }}</code> · {{ $p['nombre'] }}</li>
                @empty
                    <li class="text-slate-500">Ninguno</li>
                @endforelse
            </ul>
        </section>

        <section class="detalle-tarjeta">
            <h3 class="mb-3 font-semibold text-noche-900">Permisos que se retirarán</h3>
            <ul class="lista-impacto">
                @forelse ($impacto['retirar'] as $p)
                    <li class="impacto-retirar">
                        <span><code>{{ $p['codigo'] }}</code> · {{ $p['nombre'] }}</span>
                        <p class="mt-1 text-xs text-slate-600">Perderán el permiso: {{ $p['pierden'] }}. Lo conservarán por otro rol: {{ $p['conservan'] }}.</p>
                    </li>
                @empty
                    <li class="text-slate-500">Ninguno</li>
                @endforelse
            </ul>
        </section>
    </div>

    <div class="barra-acciones">
        <p class="text-sm text-slate-600">Al confirmar, el cambio queda registrado en el historial.</p>
        <div class="flex flex-wrap gap-2">
            <form method="POST" action="{{ route('panel.cancelar', $rol) }}">
                @csrf @method('DELETE')
                <x-boton variante="secundario">Cancelar</x-boton>
            </form>
            @if ($puedeConfirmar && ($impacto['agregar'] || $impacto['retirar']))
                <form method="POST" action="{{ route('panel.confirmar', $rol) }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <x-boton>Confirmar cambios</x-boton>
                </form>
            @endif
        </div>
    </div>
@endsection