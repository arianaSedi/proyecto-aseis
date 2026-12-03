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
            <form id="cancelar-alta" method="POST" action="{{ route('panel.cancelar-alta') }}">
                @csrf
            </form>
            @php($correoAlta = session('verificacion_alta.correo'))
            <form method="POST" action="{{ route('panel.enviar-codigo') }}" class="mb-6 space-y-3">
                @csrf
                <x-campo nombre="email" etiqueta="Correo electrónico" tipo="email" :valor="$correoAlta" maxlength="255" autocomplete="off" required />
                <div class="flex flex-wrap gap-3">
                    <x-boton variante="secundario">{{ $correoAlta ? 'Enviar otro código' : 'Enviar código de verificación' }}</x-boton>
                    @unless ($correoAlta)
                        <x-boton variante="secundario" form="cancelar-alta" formnovalidate>Cancelar</x-boton>
                    @endunless
                </div>
            </form>

            @if ($correoAlta)
                <form method="POST" action="{{ route('panel.guardar') }}" class="grid gap-4 sm:grid-cols-2">
                    @csrf
                    <input type="hidden" name="email" value="{{ $correoAlta }}">
                    <x-campo nombre="codigo_verificacion" etiqueta="Código de verificación" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{8}" maxlength="8" ayuda="Introduce el código enviado a {{ $correoAlta }}." required class="sm:col-span-2" />
                    <x-campo nombre="name" etiqueta="Nombre" maxlength="255" autocomplete="name" required class="sm:col-span-2" />
                    <x-campo nombre="password" etiqueta="Contraseña" tipo="password" autocomplete="new-password" required />
                    <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña" tipo="password" autocomplete="new-password" required />
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-fondo-100 pt-4 sm:col-span-2">
                        <p class="text-xs text-slate-500">La cuenta se creará sin roles.</p>
                        <div class="flex flex-wrap gap-3">
                            <x-boton variante="secundario" form="cancelar-alta" formnovalidate>Cancelar</x-boton>
                            <x-boton>Crear cuenta</x-boton>
                        </div>
                    </div>
                </form>
            @endif
        </section>

        <aside class="detalle-tarjeta">
            <h2 class="mb-3 font-semibold text-noche-900">Cómo funciona</h2>
            <ol class="pasos-lista">
                <li><strong>Verificar el correo</strong> con el código y completar los datos de la cuenta.</li>
                <li><strong>Abrir su ficha</strong> en Usuarios.</li>
                <li><strong>Asignar un rol</strong>: encargado de registro, evaluador económico o administrador.</li>
            </ol>
            <p class="mt-4 text-xs text-slate-500">La cuenta se creará sin roles. Puedes asignarlos después desde su ficha si tienes permiso.</p>
        </aside>
    </div>
@endsection