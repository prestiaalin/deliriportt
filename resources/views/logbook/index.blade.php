@extends('layouts.app')
@php($isPetugas = auth()->user()->isPetugas())
@section('title', $isPetugas ? 'Logbook Saya' : 'Data Logbook')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="mb-0">{{ $isPetugas ? 'Logbook Saya' : 'Data Logbook' }}</h5>
        <div class="text-muted small">{{ number_format($logs->total(), 0, ',', '.') }} data ditemukan</div>
    </div>
    <div class="d-flex gap-2">
        @if ($isPetugas)
            <a href="{{ route('logbook.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Tambah Logbook</a>
        @else
            <a href="{{ route('reports.index', array_filter(['tanggal_awal' => $filter['tanggal_awal'], 'tanggal_akhir' => $filter['tanggal_akhir'], 'status' => $filter['status'], 'petugas' => $filter['petugas']])) }}" class="btn btn-gold">
                <i class="bi bi-file-earmark-pdf me-1"></i>Buat Laporan
            </a>
        @endif
    </div>
</div>

{{-- Pencarian & filter --}}
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('logbook.index') }}" class="filter-bar">
            <div class="fb-field fb-search">
                <label class="form-label small">Cari</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="cari" value="{{ $filter['cari'] }}" class="form-control" placeholder="Aktivitas, lokasi, petugas, ID...">
                </div>
            </div>
            <div class="fb-field">
                <label class="form-label small">Dari tanggal</label>
                <input type="date" name="tanggal_awal" value="{{ $filter['tanggal_awal'] }}" class="form-control">
            </div>
            <div class="fb-field">
                <label class="form-label small">Sampai tanggal</label>
                <input type="date" name="tanggal_akhir" value="{{ $filter['tanggal_akhir'] }}" class="form-control">
            </div>
            <div class="fb-field">
                <label class="form-label small">Status</label>
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $k => $label)
                        <option value="{{ $k }}" @selected($filter['status'] === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @unless ($isPetugas)
                <div class="fb-field">
                    <label class="form-label small">Petugas</label>
                    <select name="petugas" class="form-select">
                        <option value="">Semua petugas</option>
                        @foreach ($petugasList as $p)
                            <option value="{{ $p }}" @selected($filter['petugas'] === $p)>{{ $p }}</option>
                        @endforeach
                    </select>
                </div>
            @endunless
            <div class="fb-actions">
                <button class="btn btn-primary" title="Terapkan filter"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('logbook.index') }}" class="btn btn-light" title="Reset filter" aria-label="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
            <tr>
                <th style="width:50px">No</th>
                <th>ID Logbook</th>
                <th>Tanggal</th>
                <th>Aktivitas</th>
                <th>Lokasi</th>
                @unless ($isPetugas)<th>Petugas</th>@endunless
                <th>Status</th>
                <th>Dokumentasi</th>
                <th class="text-end">Aksi</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($logs as $i => $l)
                <tr>
                    <td class="text-muted">{{ $logs->firstItem() + $i }}</td>
                    <td><span class="code-pill">{{ $l->kode }}</span></td>
                    <td class="text-nowrap">{{ \App\Support\Tanggal::indo($l->tanggal) }}</td>
                    <td><div class="text-clamp-2" style="max-width:300px">{{ $l->aktivitas }}</div></td>
                    <td class="text-nowrap"><i class="bi bi-geo-alt text-muted"></i> {{ $l->lokasi }}</td>
                    @unless ($isPetugas)<td class="text-nowrap">{{ $l->petugas }}</td>@endunless
                    <td><x-status-badge :status="$l->status" /></td>
                    <td>
                        @if ($l->dokumentasi->isNotEmpty())
                            <div class="d-flex align-items-center gap-2">
                                <span class="thumb-stack d-inline-flex">
                                    @foreach ($l->dokumentasi->take(3) as $d)
                                        <img src="{{ $d->url }}" class="thumb" alt="Foto" loading="lazy" role="button"
                                             data-bs-toggle="modal" data-bs-target="#photoModal" data-src="{{ $d->url }}" data-title="{{ $l->kode }}">
                                    @endforeach
                                </span>
                                <span class="small text-muted">{{ $l->dokumentasi->count() }}</span>
                            </div>
                        @else
                            <span class="small text-muted">-</span>
                        @endif
                    </td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('logbook.show', $l) }}" class="btn btn-sm btn-light btn-icon" data-bs-toggle="tooltip" title="Detail"><i class="bi bi-eye"></i></a>
                        @if (! $isPetugas || $l->isOwnedBy(auth()->user()))
                            <a href="{{ route('logbook.edit', $l) }}" class="btn btn-sm btn-light btn-icon" data-bs-toggle="tooltip" title="Edit"><i class="bi bi-pencil"></i></a>
                        @endif
                        @if ($isPetugas && $l->isOwnedBy(auth()->user()))
                            <form method="POST" action="{{ route('logbook.destroy', $l) }}" class="d-inline" data-confirm="Hapus logbook {{ $l->kode }} beserta seluruh fotonya?">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-light btn-icon text-danger" data-bs-toggle="tooltip" title="Hapus"><i class="bi bi-trash"></i></button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9">
                    <x-empty-state icon="bi-journal-x" title="Data logbook tidak ditemukan" text="Ubah kata kunci atau filter pencarian.">
                        @if ($isPetugas)
                            <a href="{{ route('logbook.create') }}" class="btn btn-primary btn-sm mt-3"><i class="bi bi-plus-lg me-1"></i>Tambah Logbook</a>
                        @endif
                    </x-empty-state>
                </td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())
        <div class="card-body border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="small text-muted">Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }}</span>
            {{ $logs->onEachSide(1)->links() }}
        </div>
    @endif
</div>
@endsection
