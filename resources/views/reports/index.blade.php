@extends('layouts.app')
@section('title', 'Laporan Logbook')

@section('content')
@php
    $q = array_filter([
        'tanggal_awal' => $filter['tanggal_awal'],
        'tanggal_akhir' => $filter['tanggal_akhir'],
        'petugas' => $filter['petugas'],
        'status' => $filter['status'],
        'foto' => $filter['foto'] ? '1' : '0',
    ], fn ($v) => $v !== null && $v !== '');
@endphp

<div class="card mb-3">
    <div class="card-header"><h6><i class="bi bi-sliders me-2 text-navy"></i>Filter Laporan</h6></div>
    <div class="card-body">
        <form method="GET" action="{{ route('reports.index') }}" class="filter-bar">
            <div class="fb-field">
                <label class="form-label" for="tanggal_awal">Tanggal Awal</label>
                <input type="date" id="tanggal_awal" name="tanggal_awal" value="{{ $filter['tanggal_awal'] }}" class="form-control" required>
            </div>
            <div class="fb-field">
                <label class="form-label" for="tanggal_akhir">Tanggal Akhir</label>
                <input type="date" id="tanggal_akhir" name="tanggal_akhir" value="{{ $filter['tanggal_akhir'] }}" class="form-control" required>
            </div>
            <div class="fb-field">
                <label class="form-label" for="petugas">Petugas</label>
                <select id="petugas" name="petugas" class="form-select">
                    <option value="">Semua petugas</option>
                    @foreach ($petugasList as $p)
                        <option value="{{ $p }}" @selected($filter['petugas'] === $p)>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fb-field">
                <label class="form-label" for="status">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach ($statusOptions as $k => $label)
                        <option value="{{ $k }}" @selected($filter['status'] === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fb-foot">
                <div class="d-flex flex-wrap gap-1 align-items-center">
                    <span class="small text-muted me-1 align-self-center">Cepat:</span>
                    @php
                        $cepat = [
                            'Bulan ini' => [now()->startOfMonth(), now()],
                            'Bulan lalu' => [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
                            'Tahun ini' => [now()->startOfYear(), now()],
                        ];
                    @endphp
                    @foreach ($cepat as $nama => [$a, $b])
                        <a class="btn btn-sm btn-light" href="{{ route('reports.index', array_merge($q, ['tanggal_awal' => $a->toDateString(), 'tanggal_akhir' => $b->toDateString()])) }}">{{ $nama }}</a>
                    @endforeach
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="form-check me-2">
                    <input type="hidden" name="foto" value="0">
                    <input class="form-check-input" type="checkbox" name="foto" value="1" id="foto" @checked($filter['foto'])>
                    <label class="form-check-label small" for="foto">Sertakan foto di PDF</label>
                </div>
                <a href="{{ route('reports.index') }}" class="btn btn-light" title="Reset filter" aria-label="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Tampilkan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-stat-card label="Total Kegiatan" :value="$ringkasan['total']" icon="bi-journal-text" color="navy" :note="$ringkasan['petugas'].' petugas terlibat'" /></div>
    <div class="col-6 col-lg-3"><x-stat-card label="Selesai" :value="$ringkasan['selesai']" icon="bi-check2-circle" color="green" /></div>
    <div class="col-6 col-lg-3"><x-stat-card label="Proses" :value="$ringkasan['proses']" icon="bi-arrow-repeat" color="blue" /></div>
    <div class="col-6 col-lg-3"><x-stat-card label="Pending" :value="$ringkasan['pending']" icon="bi-hourglass-split" color="gold" /></div>
</div>

<div class="card table-card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h6 class="mb-0">Laporan Data Logbook</h6>
            <div class="small text-muted">Periode: {{ $periode }}</div>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('reports.preview', $q) }}" target="_blank" class="btn btn-primary {{ $logs->isEmpty() ? 'disabled' : '' }}">
                <i class="bi bi-printer me-1"></i>Pratinjau & Cetak
            </a>
            <a href="{{ route('reports.pdf', $q + ['mode' => 'unduh']) }}" class="btn btn-gold {{ $logs->isEmpty() ? 'disabled' : '' }}">
                <i class="bi bi-download me-1"></i>Unduh PDF
            </a>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>No</th><th>ID Logbook</th><th>Tanggal</th><th>Aktivitas</th><th>Lokasi</th><th>Petugas</th><th>Status</th><th>Foto</th></tr></thead>
            <tbody>
            @forelse ($logs as $i => $l)
                <tr>
                    <td class="text-muted">{{ $i + 1 }}</td>
                    <td><a href="{{ route('logbook.show', $l) }}" class="code-pill text-decoration-none">{{ $l->kode }}</a></td>
                    <td class="text-nowrap">{{ \App\Support\Tanggal::indo($l->tanggal) }}</td>
                    <td><div class="text-clamp-2" style="max-width:340px">{{ $l->aktivitas }}</div></td>
                    <td>{{ $l->lokasi }}</td>
                    <td class="text-nowrap">{{ $l->petugas }}</td>
                    <td><x-status-badge :status="$l->status" /></td>
                    <td>
                        @if ($l->dokumentasi->isNotEmpty())
                            <span class="thumb-stack d-inline-flex">
                                @foreach ($l->dokumentasi->take(3) as $d)
                                    <img src="{{ $d->url }}" class="thumb" alt="Foto" loading="lazy" role="button" data-bs-toggle="modal" data-bs-target="#photoModal" data-src="{{ $d->url }}" data-title="{{ $l->kode }}">
                                @endforeach
                            </span>
                        @else
                            <span class="small text-muted">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="8"><x-empty-state icon="bi-file-earmark-x" title="Tidak ada data pada periode ini" text="Ubah rentang tanggal atau filter laporan." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
