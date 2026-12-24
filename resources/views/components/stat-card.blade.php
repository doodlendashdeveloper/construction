@props([
    'label',
    'value',
    'icon' => 'bi-bar-chart',
    'tone' => 'primary',
    'meta' => null,
])

<div {{ $attributes->merge(['class' => 'od-stat-card' . ($tone ? ' tone-' . $tone : '')]) }}>
    <div class="d-flex align-items-start justify-content-between gap-3">
        <div class="min-w-0">
            <div class="od-stat-label">{{ $label }}</div>
            <div class="od-stat-value tabular-nums">{{ $value }}</div>
        </div>
        <span class="od-stat-icon {{ $tone ? 'tone-' . $tone : '' }}">
            <i class="bi {{ $icon }}"></i>
        </span>
    </div>
    @if($meta)
        <div class="od-stat-meta mt-3 pt-2 border-top text-muted small d-flex align-items-center gap-1">
            {{ $meta }}
        </div>
    @endif
</div>
