@props(['titulo', 'valor', 'nota' => null, 'color' => 'petroleo', 'href' => null])

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class('metric transition') }}>
        <span class="metric-arrow" aria-hidden="true">↗</span>
@else
    <div {{ $attributes->class('metric') }}>
@endif
    <span class="metric-label">{{ $titulo }}</span>
    <strong>{{ $valor }}</strong>
    @if ($nota)<small>{{ $nota }}</small>@endif
@if ($href)
    </a>
@else
    </div>
@endif