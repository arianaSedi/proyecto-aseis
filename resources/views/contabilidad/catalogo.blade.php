@extends('contabilidad.layout')

@section('titulo', 'Catálogo contable')

@section('contabilidad')
    @can('contabilidad.registrar')
        <details class="mb-6 rounded-2xl bg-white p-5 shadow-sm" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer font-semibold">Agregar cuenta</summary>
            <form method="POST" action="{{ route('contabilidad.cuentas.guardar') }}" class="mt-4 grid items-end gap-4 sm:grid-cols-2 xl:grid-cols-5">
                @csrf
                <x-campo nombre="codigo" etiqueta="Código" maxlength="20" required />
                <x-campo nombre="nombre" etiqueta="Nombre" maxlength="120" required />
                <label class="text-sm text-slate-600">Clase
                    <select name="clase" class="mt-1 block w-full rounded-xl border border-fondo-300 p-2" required>
                        @foreach ($clases as $clave => $clase)
                            <option value="{{ $clave }}" @selected(old('clase') === $clave)>{{ $clase }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-sm text-slate-600">Naturaleza
                    <select name="naturaleza" class="mt-1 block w-full rounded-xl border border-fondo-300 p-2" required>
                        <option value="D" @selected(old('naturaleza') === 'D')>Deudora</option>
                        <option value="H" @selected(old('naturaleza') === 'H')>Acreedora</option>
                    </select>
                </label>
                <x-boton>Agregar</x-boton>
            </form>
        </details>
    @endcan
    <div class="analysis-table">
        <table class="text-sm">
            <thead><tr>
                <th scope="col" class="text-left">Código</th>
                <th scope="col" class="text-left">Cuenta</th>
                <th scope="col" class="text-left">Clase</th>
                <th scope="col" class="text-left">Naturaleza</th>
            </tr></thead>
            <tbody>
                @foreach ($cuentas as $cuenta)
                    <tr class="text-left">
                        <td>{{ $cuenta->codigo }}</td>
                        <td><a class="text-petroleo-700 underline" href="{{ route('contabilidad.reporte', ['reporte' => 'mayor', 'cuenta' => $cuenta->id]) }}">{{ $cuenta->nombre }}</a></td>
                        <td>{{ $clases[$cuenta->clase] }}</td>
                        <td>{{ $cuenta->naturaleza === 'D' ? 'Deudora' : 'Acreedora' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
