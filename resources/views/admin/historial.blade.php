@extends('admin.layout')

@section('titulo', 'Historial de cambios')

@section('panel')
    <x-tarjeta class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead><tr>
                <th>Fecha (UTC)</th><th>Usuario</th><th>Registro</th><th>Campo</th><th>Antes</th><th>Después</th>
            </tr></thead>
            <tbody>
                @forelse ($cambios as $cambio)
                    <tr class="border-t">
                        <td class="py-2">{{ $cambio->fecha }}</td>
                        <td>{{ $cambio->actor_nombre }} (#{{ $cambio->actor_id }})</td>
                        <td>{{ $cambio->entidad }} #{{ $cambio->registro_id }} · {{ $cambio->referencia }}</td>
                        <td>{{ $cambio->campo }}</td><td>{{ $cambio->anterior }}</td><td>{{ $cambio->nuevo }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-4">Todavía no hay cambios registrados.</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $cambios->links() }}
    </x-tarjeta>
@endsection
