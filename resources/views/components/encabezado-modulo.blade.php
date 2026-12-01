@props(['icono', 'titulo', 'seccion' => 'Ingeniería económica'])

<section {{ $attributes->merge(['class' => 'encabezado-modulo']) }}>
    <div class="flex min-w-0 items-start gap-4">
        <span class="modulo-icono modulo-icono-grande"><x-icono :nombre="$icono" class="h-6 w-6" /></span>
        <div class="min-w-0">
            <p class="text-xs font-semibold tracking-wider text-petroleo-600 uppercase">{{ $seccion }}</p>
            <h2 class="mt-1 text-2xl font-bold tracking-tight text-noche-900">{{ $titulo }}</h2>
            @isset($descripcion)
                <div class="mt-1 max-w-3xl text-sm text-slate-600">{{ $descripcion }}</div>
            @endisset
        </div>
    </div>
    @if ($slot->isNotEmpty())
        <div class="shrink-0">{{ $slot }}</div>
    @endif
</section>