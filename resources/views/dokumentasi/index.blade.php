@extends('layouts.app')
@php($isPetugas = auth()->user()->isPetugas())
@section('title', $isPetugas ? 'Dokumentasi Saya' : 'Dokumentasi Kegiatan')

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="filter-bar">
            <div class="fb-field fb-search">
                <label class="form-label small">Cari kegiatan</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="cari" value="{{ $filter['cari'] ?? '' }}" class="form-control" placeholder="Aktivitas, lokasi, petugas...">
                </div>
            </div>
            <div class="fb-field">
                <label class="form-label small">Dari tanggal</label>
                <input type="date" name="tanggal_awal" value="{{ $filter['tanggal_awal'] ?? '' }}" class="form-control">
            </div>
            <div class="fb-field">
                <label class="form-label small">Sampai tanggal</label>
                <input type="date" name="tanggal_akhir" value="{{ $filter['tanggal_akhir'] ?? '' }}" class="form-control">
            </div>
            @unless ($isPetugas)
            <div class="fb-field">
                <label class="form-label small">Petugas</label>
                <select name="petugas" class="form-select">
                    <option value="">Semua petugas</option>
                    @foreach ($petugasList as $p)
                        <option value="{{ $p }}" @selected(($filter['petugas'] ?? '') === $p)>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
            @endunless
            <div class="fb-actions">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('dokumentasi.index') }}" class="btn btn-light" title="Reset filter" aria-label="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="d-flex justify-content-between align-items-center mb-2">
    <div class="small text-muted">{{ number_format($fotos->total(), 0, ',', '.') }} foto dokumentasi</div>
</div>

@if ($fotos->isEmpty())
    <div class="card"><x-empty-state icon="bi-images" title="Belum ada foto dokumentasi" text="{{ $isPetugas ? 'Unggah foto saat menambahkan atau mengedit logbook Anda.' : 'Foto diunggah petugas saat menambahkan atau mengedit logbook.' }}" /></div>
@else
    <div class="row g-3">
        @foreach ($fotos as $f)
            <div class="col-6 col-md-4 col-xl-3">
                <div class="card h-100 overflow-hidden">
                    <a class="gallery-item rounded-0" href="#" data-bs-toggle="modal" data-bs-target="#photoModal" data-src="{{ $f->url }}"
                       data-title="{{ $f->logbook?->kode }} — {{ $f->logbook?->petugas }}">
                        <img src="{{ $f->url }}" alt="Dokumentasi" loading="lazy">
                        <span class="caption"><i class="bi bi-geo-alt"></i> {{ \Illuminate\Support\Str::limit($f->logbook?->lokasi, 28) }}</span>
                    </a>
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            @if ($f->logbook)
                                <a href="{{ route('logbook.show', $f->logbook) }}" class="code-pill text-decoration-none">{{ $f->logbook->kode }}</a>
                                <x-status-badge :status="$f->logbook->status" />
                            @endif
                        </div>
                        <div class="small text-clamp-2">{{ $f->logbook?->aktivitas }}</div>
                        <div class="small text-muted mt-1"><i class="bi bi-person"></i> {{ $f->logbook?->petugas }} · {{ \App\Support\Tanggal::indo($f->logbook?->tanggal) }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    @if ($fotos->hasPages())
        <div class="mt-3">{{ $fotos->links() }}</div>
    @endif
@endif
@endsection
