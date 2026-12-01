@extends('admin.layout')
@section('titulo', 'Crear cuenta')
@section('panel')
    <div class="grid items-start gap-6 lg:grid-cols-3">
        <section class="detalle-tarjeta lg:col-span-2">
            <div class="detalle-cabecera">
                <div>
                    <h2 class="text-lg font-semibold text-noche-900">Nueva cuenta</h2>
                    <p class="text-sm text-slate-500">Datos de acceso de la persona que usará ASEIS.</p>
                </div>
            </div>
            <form method="POST" action="{{ route('panel.guardar') }}" class="grid gap-4 sm:grid-cols-2">
                @csrf
                <x-campo nombre="name" etiqueta="Nombre" maxlength="255" autocomplete="name" required class="sm:col-span-2" />
                <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" maxlength="255" autocomplete="off" required class="sm:col-span-2" />
                <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="new-password" required />
                <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña" tipo="password" autocomplete="new-password" required />
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-fondo-100 pt-4 sm:col-span-2">
                    <p class="text-xs text-slate-500">La cuenta se creará sin roles.</p>
                    <x-boton>Crear cuenta</x-boton>
                </div>
            </form>
        </section>

        <aside class="detalle-tarjeta">
            <h2 class="mb-3 font-semibold text-noche-900">Cómo funciona</h2>
            <ol class="pasos-lista">
                <li><strong>Crear la cuenta</strong> con nombre, correo y contraseña.</li>
                <li><strong>Abrir su ficha</strong> en Usuarios.</li>
                <li><strong>Asignar un rol</strong>: encargado de registro, evaluador económico o administrador.</li>
            </ol>
            <p class="mt-4 text-xs text-slate-500">La cuenta se creará sin roles. Puedes asignarlos después desde su ficha si tienes permiso.</p>
        </aside>
    </div>
@endsection