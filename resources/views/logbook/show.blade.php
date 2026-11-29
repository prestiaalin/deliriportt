@extends('layouts.app')
@section('title', 'Detail Logbook')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('logbook.index') }}" class="text-decoration-none">Logbook</a></li>
    <li class="breadcrumb-item active">{{ $log->kode }}</li>
@endsection

@section('content')
@php($u = auth()->user())
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="d-flex align-items-center gap-2">
        <span class="code-pill fs-6">{{ $log->kode }}</span>
        <x-status-badge :status="$log->status" />
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('logbook.index') }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
        @if ($u->isSupervisor() || ($u->isPetugas() && $log->isOwnedBy($u)))
            <a href="{{ route('logbook.edit', $log) }}" class="btn btn-primary"><i class="bi bi-pencil me-1"></i>Edit</a>
        @endif
        @if ($u->isPetugas() && $log->isOwnedBy($u))
            <form method="POST" action="{{ route('logbook.destroy', $log) }}" data-confirm="Hapus logbook {{ $log->kode }} beserta seluruh fotonya?">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger"><i class="bi bi-trash me-1"></i>Hapus</button>
            </form>
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><h6><i class="bi bi-info-circle me-2 text-navy"></i>Informasi Kegiatan</h6></div>
            <div class="card-body">
                <dl class="detail-list mb-0">
                    <dt>ID Logbook</dt><dd>{{ $log->kode }} <span class="text-muted small">(#{{ $log->id_logbook }})</span></dd>
                    <dt>Tanggal Kegiatan</dt><dd>{{ $log->tanggal?->translatedFormat('l') }}, {{ \App\Support\Tanggal::indo($log->tanggal) }}</dd>
                    <dt>Lokasi</dt><dd><i class="bi bi-geo-alt text-muted me-1"></i>{{ $log->lokasi }}</dd>
                    <dt>Petugas</dt>
                    <dd class="d-flex align-items-center gap-2">
                        <x-avatar :user="$log->petugasUser" size="sm" />
                        <div>
                            {{ $log->petugas }}
                            @if ($log->petugasUser?->unit_kerja)<div class="small text-muted">{{ $log->petugasUser->unit_kerja }}</div>@endif
                        </div>
                    </dd>
                    <dt>Status Kegiatan</dt><dd><x-status-badge :status="$log->status" /></dd>
                    <dt>Jumlah Dokumentasi</dt><dd class="mb-0">{{ $log->dokumentasi->count() }} foto</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header"><h6><i class="bi bi-card-text me-2 text-navy"></i>Uraian Aktivitas</h6></div>
            <div class="card-body"><p class="mb-0" style="white-space:pre-line">{{ $log->aktivitas }}</p></div>
        </div>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6><i class="bi bi-images me-2 text-navy"></i>Dokumentasi Foto</h6>
                <span class="small text-muted">Klik foto untuk memperbesar</span>
            </div>
            <div class="card-body">
                @if ($log->dokumentasi->isEmpty())
                    <x-empty-state icon="bi-image" title="Belum ada foto dokumentasi" />
                @else
                    <div class="row g-2">
                        @foreach ($log->dokumentasi as $i => $d)
                            <div class="col-6 col-md-4">
                                @if ($d->fileExists())
                                    <a class="gallery-item" href="#" data-bs-toggle="modal" data-bs-target="#photoModal" data-src="{{ $d->url }}" data-title="{{ $log->kode }} — Foto {{ $i + 1 }}">
                                        <img src="{{ $d->url }}" alt="Dokumentasi {{ $i + 1 }}" loading="lazy">
                                        <span class="caption">Foto {{ $i + 1 }}</span>
                                    </a>
                                @else
                                    <div class="gallery-item d-grid text-center small text-muted p-2" style="place-items:center;cursor:default">
                                        <span><i class="bi bi-exclamation-triangle d-block fs-4"></i>File tidak ditemukan</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
