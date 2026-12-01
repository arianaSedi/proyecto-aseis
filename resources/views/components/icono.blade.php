@props(['nombre'])

@php
    $trazos = [
        'inicio' => 'M3 11l9-8 9 8M5 10v10h14V10',
        'matematica' => 'M6 3h12v18H6zM9 7h6M9 12h.01M12 12h.01M15 12h.01M9 16h.01M12 16h.01M15 16h.01',
        'alternativas' => 'M9 6h11M9 12h11M9 18h11M4 6h.01M4 12h.01M4 18h.01',
        'evaluacion' => 'M4 20V11M10 20V5M16 20v-8M3 20h18',
        'depreciacion' => 'M3 7l6 6 4-4 8 8M21 11v6h-6',
        'impuestos' => 'M19 5L5 19M7 7h.01M17 17h.01',
        'reemplazo' => 'M4 4v6h6M20 20v-6h-6M5.5 15a7 7 0 0 0 12 2.5M18.5 9a7 7 0 0 0-12-2.5',
        'contabilidad' => 'M5 4h14v16H5zM9 8h6M9 12h6M9 16h3',
        'costos' => 'M3 12l9-9h9v9l-9 9zM16 8h.01',
        'correo' => 'M3 6h18v12H3zM3 7l9 6 9-6',
        'candado' => 'M6 11h12v9H6zM8 11V8a4 4 0 0 1 8 0v3',
        'ojo' => 'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12zM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
        'escudo' => 'M12 3l8 3v6c0 4.5-3.4 8.3-8 9-4.6-.7-8-4.5-8-9V6zM9 12l2 2 4-4',
        'documento' => 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6',
        'flecha' => 'M5 12h14M13 6l6 6-6 6',
        'calendario' => 'M4 6h16v14H4zM4 10h16M8 3v4M16 3v4',
        'buscar' => 'M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4',
        'alerta' => 'M12 4l9 16H3zM12 10v4M12 17h.01',
        'usuarios' => 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM22 19v-1a4 4 0 0 0-3-3.9M16 4.1a3 3 0 0 1 0 5.8',
        'usuario-mas' => 'M15 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M8.5 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19 8v6M16 11h6',
        'llave' => 'M15 7a3 3 0 1 1 0 6 3 3 0 0 1 0-6zM12.5 11.5L4 20M7 17l2 2M5 19l2 2',
        'reloj' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zM12 7v5l3 2',
    ];
@endphp

<svg {{ $attributes->merge(['class' => 'h-5 w-5 shrink-0']) }} aria-hidden="true" fill="none" stroke="currentColor"
     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
    <path d="{{ $trazos[$nombre] ?? $trazos['documento'] }}" />
</svg>