@extends('contabilidad.layout')

@section('titulo', 'Registro contable')

@section('contabilidad')
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-xl font-semibold">Libro diario</h2>
        @can('contabilidad.registrar')
            <x-boton :href="route('contabilidad.crear')">Nuevo asiento</x-boton>
        @endcan
    </div>
    <div class="analysis-table">
        <table class="text-sm">
            <thead><tr>
                <th scope="col" class="text-left">Asiento</th>
                <th scope="col" class="text-left">Fecha</th>
                <th scope="col" class="text-left">Tipo</th>
                <th scope="col" class="text-left">Concepto</th>
            </tr></thead>
            <tbody>
                @forelse ($asientos as $asiento)
                    <tr class="text-left">
                        <td><a class="font-semibold text-petroleo-700 underline" href="{{ route('contabilidad.asiento', $asiento->id) }}">#{{ $asiento->id }}</a></td>
                        <td class="whitespace-nowrap">{{ $asiento->fecha }}</td>
                        <td>{{ $tipos[$asiento->tipo] }}</td>
                        <td>{{ $asiento->concepto }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-left text-slate-600">El diario aún no tiene asientos. Puedes consultar el registro histórico en Caja general.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $asientos->links() }}</div>
@endsection
