@props(['label', 'value', 'icon' => 'bi-bar-chart', 'color' => 'navy', 'note' => null, 'url' => null])
@if ($url)
<a href="{{ $url }}" class="card stat-card tone-{{ $color }}">
@else
<div class="card stat-card tone-{{ $color }}">
@endif
    <div class="card-body d-flex align-items-start justify-content-between gap-3">
        <div>
            <div class="stat-label">{{ $label }}</div>
            <div class="stat-value mt-1">{{ number_format((int) $value, 0, ',', '.') }}</div>
            @if ($note)
                <div class="stat-note mt-1">{{ $note }}</div>
            @endif
        </div>
        <div class="stat-icon"><i class="bi {{ $icon }}"></i></div>
    </div>
@if ($url)
</a>
@else
</div>
@endif
