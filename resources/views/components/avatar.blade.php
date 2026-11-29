@props(['user', 'size' => null])
@php($kelas = 'avatar'.($size ? ' avatar-'.$size : ''))
@if ($user && $user->foto_url)
    <img src="{{ $user->foto_url }}" alt="Foto {{ $user->nama }}" {{ $attributes->merge(['class' => $kelas]) }}>
@else
    <span {{ $attributes->merge(['class' => $kelas]) }}>{{ $user?->inisial ?? 'U' }}</span>
@endif
