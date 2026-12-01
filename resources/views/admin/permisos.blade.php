@extends('admin.layout')
@section('titulo', 'Catálogo de permisos')
@section('panel')
    <p class="mb-4 text-sm text-slate-600">
        Cada permiso identifica una acción concreta. Los roles agrupan permisos y las cuentas reciben roles.
        Total en el catálogo: <strong>{{ $permisos->count() }}</strong>.
    </p>
    <div class="grid items-start gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($permisos->groupBy(fn ($p) => str($p->codigo)->before('.')->toString()) as $modulo => $grupo)
            <section class="detalle-tarjeta">
                <div class="mb-3 flex items-center justify-between">
                    <h2 class="font-semibold text-noche-900">{{ ucfirst($modulo) }}</h2>
                    <span class="chip-rol-tabla">{{ $grupo->count() }}</span>
                </div>
                <ul class="lista-permisos">
                    @foreach ($grupo as $permiso)
                        <li>
                            <code>{{ $permiso->codigo }}</code>
                            <span>{{ $permiso->nombre }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
@endsection