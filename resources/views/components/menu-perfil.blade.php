@props(['usuario', 'iniciales', 'roles'])

@php
    $modulos = [
        'Administración' => ['usuarios', 'roles', 'permisos', 'historial'],
        'Ingeniería económica' => ['matematica', 'alternativas', 'cotizaciones', 'evaluacion', 'depreciacion', 'impuestos', 'reemplazo'],
        'Sistemas contables' => ['contabilidad', 'costos'],
    ];
    $permisos = \App\Models\Permiso::query()
        ->whereHas('roles.usuarios', fn ($consulta) => $consulta->whereKey($usuario->getKey()))
        ->orderBy('nombre')
        ->get(['codigo', 'nombre'])
        ->groupBy(function ($permiso) use ($modulos) {
            $prefijo = \Illuminate\Support\Str::before($permiso->codigo, '.');

            foreach ($modulos as $modulo => $prefijos) {
                if (in_array($prefijo, $prefijos, true)) {
                    return $modulo;
                }
            }

            return 'Otros permisos';
        });
@endphp

<details id="menuPerfil" class="group/perfil relative min-w-0">
    <summary aria-label="Menú de perfil"
             class="flex cursor-pointer list-none items-center gap-2 rounded-full focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-petroleo-600 sm:gap-3 [&::-webkit-details-marker]:hidden">
        <span class="avatar" aria-hidden="true">{{ $iniciales }}</span>
        <span class="hidden min-w-0 leading-tight sm:block">
            <span class="block truncate text-sm font-semibold text-noche-900">{{ $usuario->name }}</span>
            <span class="block truncate text-xs text-slate-500">{{ $roles->isNotEmpty() ? $roles->join(' · ') : 'Sin rol asignado' }}</span>
        </span>
        <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-petroleo-700 transition-transform group-open/perfil:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6" />
        </svg>
    </summary>

    <div class="absolute top-full right-0 mt-3 flex max-h-[min(70dvh,36rem)] w-[min(25rem,calc(100vw-2rem))] flex-col overflow-auto rounded-2xl border border-slate-200 bg-white text-sm shadow-xl">
        <div class="flex items-start gap-3 border-b border-slate-200 p-4">
            <span class="avatar avatar-grande" aria-hidden="true">{{ $iniciales }}</span>
            <div class="min-w-0 flex-1">
                <p class="font-semibold break-words text-noche-900">{{ $usuario->name }}</p>
                <p class="break-all text-slate-600">{{ $usuario->email }}</p>
                <div class="mt-2 flex flex-wrap gap-1">
                    @forelse ($roles as $rol)
                        <span class="rounded-full bg-petroleo-50 px-2 py-0.5 text-xs font-semibold text-petroleo-700">{{ $rol }}</span>
                    @empty
                        <span class="text-xs text-slate-600">Sin rol asignado</span>
                    @endforelse
                </div>
            </div>
            <button type="button" data-cerrar-menu-perfil aria-label="Cerrar menú de perfil"
                    class="rounded-lg px-2 text-xl leading-8 text-slate-600 hover:bg-slate-100">&times;</button>
        </div>

        <section class="space-y-3 p-4" aria-labelledby="tituloPermisosPerfil">
            <h2 id="tituloPermisosPerfil" class="flex items-center gap-2 font-semibold text-noche-900">
                <x-icono nombre="escudo" class="h-5 w-5 text-petroleo-700" />
                Permisos
            </h2>
            @foreach ([...array_keys($modulos), 'Otros permisos'] as $modulo)
                @if ($permisosModulo = $permisos->get($modulo))
                    <div>
                        <h3 class="mb-1.5 text-xs font-semibold text-slate-600">{{ $modulo }}</h3>
                        <ul class="flex flex-wrap gap-1.5">
                            @foreach ($permisosModulo as $permiso)
                                <li class="rounded-full bg-slate-100 px-2.5 py-1 text-xs break-words text-noche-900">{{ $permiso->nombre }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            @endforeach
            @if ($permisos->isEmpty())
                <p class="text-slate-600">Sin permisos asignados.</p>
            @endif
        </section>

        <div class="sticky bottom-0 grid grid-cols-2 gap-2 border-t border-slate-200 bg-white p-4">
            <a href="{{ route('perfil.mostrar') }}" @if (request()->routeIs('perfil.*')) aria-current="page" @endif
               class="flex items-center justify-center rounded-xl border border-petroleo-600 px-2 py-2 text-center font-semibold text-petroleo-700 hover:bg-petroleo-50">
                Ver mi perfil
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex h-full w-full items-center justify-center gap-1.5 rounded-xl bg-red-50 px-2 py-2 font-semibold text-red-700 hover:bg-red-100">
                    <svg class="h-4 w-4 shrink-0" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M15 4h4v16h-4M10 8l-4 4 4 4M6 12h10" /></svg>
                    Cerrar sesión
                </button>
            </form>
        </div>
    </div>
</details>
