@props(['icon' => 'bi-inbox', 'title' => 'Data belum tersedia', 'text' => null])
<div class="empty-state">
    <i class="bi {{ $icon }}"></i>
    <div class="fw-semibold text-dark">{{ $title }}</div>
    @if ($text)
        <div class="small mt-1">{{ $text }}</div>
    @endif
    {{ $slot }}
</div>
