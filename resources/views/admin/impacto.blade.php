@extends('admin.layout')
@section('titulo', 'Revisar impacto')
@section('panel')
    <x-tarjeta :titulo="$rol->nombre">
        <p>Usuarios asignados al rol: <strong>{{ $impacto['usuarios'] }}</strong></p>
        <h3 class="mt-4 font-semibold">Permisos que se agregarán</h3>
        <ul class="text-sm">
            @forelse ($impacto['agregar'] as $p)
                <li class="py-1">{{ $p['codigo'] }} · {{ $p['nombre'] }}</li>
            @empty <li>Ninguno</li> @endforelse
        </ul>
        <h3 class="mt-4 font-semibold">Permisos que se retirarán</h3>
        <ul class="divide-y divide-slate-100 text-sm">
            @forelse ($impacto['retirar'] as $p)
                <li class="py-2"><strong>{{ $p['codigo'] }}</strong> · {{ $p['nombre'] }}
                    <p>Perderán el permiso: {{ $p['pierden'] }}. Lo conservarán por otro rol: {{ $p['conservan'] }}.</p>
                </li>
            @empty <li>Ninguno</li> @endforelse
        </ul>
        <div class="mt-6 flex flex-wrap gap-3">
            @if ($puedeConfirmar && ($impacto['agregar'] || $impacto['retirar']))
                <form method="POST" action="{{ route('panel.confirmar', $rol) }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <x-boton>Confirmar cambios</x-boton>
                </form>
            @endif
            <form method="POST" action="{{ route('panel.cancelar', $rol) }}">
                @csrf @method('DELETE')
                <x-boton variante="secundario">Cancelar</x-boton>
            </form>
        </div>
    </x-tarjeta>
@endsection
