@extends('layouts.sistema')

@section('titulo', 'Mi perfil')

@section('contenido')
    <div class="grid max-w-5xl items-start gap-6 lg:grid-cols-2">
        <x-tarjeta titulo="Mis datos">
            <dl class="space-y-4 text-sm">
                <div>
                    <dt class="text-slate-600">Nombre</dt>
                    <dd class="mt-1 break-words font-medium">{{ $cuenta->name }}</dd>
                </div>
                <div>
                    <dt class="text-slate-600">Correo electrónico</dt>
                    <dd class="mt-1 break-all font-medium">{{ $cuenta->email }}</dd>
                    <dd class="mt-1 text-slate-600">{{ $cuenta->hasVerifiedEmail() ? 'Correo confirmado' : 'Pendiente de confirmación' }}</dd>
                </div>
                <div>
                    <dt class="text-slate-600">Roles asignados</dt>
                    <dd class="mt-1">
                        @if ($rolesUsuario->isEmpty())
                            Sin roles asignados
                        @else
                            <ul class="flex flex-wrap gap-2">
                                @foreach ($rolesUsuario as $rol)
                                    <li class="min-w-0 break-words"><x-insignia color="azul">{{ $rol }}</x-insignia></li>
                                @endforeach
                            </ul>
                        @endif
                    </dd>
                </div>
            </dl>

            @unless ($cuenta->hasVerifiedEmail())
                <form method="POST" action="{{ route('verification.send') }}" class="mt-4">
                    @csrf
                    <x-boton variante="secundario">Reenviar correo de confirmación</x-boton>
                </form>
            @endunless

            <form method="POST" action="{{ route('logout') }}" class="mt-6 border-t border-fondo-300 pt-5">
                @csrf
                <x-boton variante="secundario">Cerrar sesión</x-boton>
            </form>
        </x-tarjeta>

        <x-tarjeta titulo="Cambiar contraseña">
            <form method="POST" action="{{ route('perfil.contrasena') }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <x-campo nombre="current_password" etiqueta="Contraseña actual" tipo="password" autocomplete="current-password" required />
                <x-campo nombre="password" etiqueta="Contraseña nueva" tipo="password" autocomplete="new-password" required />
                <x-campo nombre="password_confirmation" etiqueta="Confirmar contraseña nueva" tipo="password" autocomplete="new-password" required />
                <x-boton>Guardar contraseña</x-boton>
            </form>
        </x-tarjeta>
    </div>
@endsection
