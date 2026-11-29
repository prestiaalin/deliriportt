@props(['user'])
@php
    $warna = ['aktif' => 'success', 'menunggu' => 'warning', 'nonaktif' => 'danger'][$user->statusKey()] ?? 'secondary';
@endphp
<span class="badge-status st-{{ $warna }}">{{ $user->status_label }}</span>
