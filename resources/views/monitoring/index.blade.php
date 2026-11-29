@extends('layouts.app')
@section('title', 'Monitoring Petugas')

@section('content')
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" class="filter-bar">
            <div class="fb-field">
                <label class="form-label small">Dari tanggal</label>
                <input type="date" name="tanggal_awal" value="{{ $awal }}" class="form-control">
            </div>
            <div class="fb-field">
                <label class="form-label small">Sampai tanggal</label>
                <input type="date" name="tanggal_akhir" value="{{ $akhir }}" class="form-control">
            </div>
            <div class="fb-field fb-wide">
                <label class="form-label small">Riwayat aktivitas pengguna</label>
                <select name="pengguna" class="form-select">
                    <option value="">Semua pengguna</option>
                    @foreach ($pengguna as $p)
                        <option value="{{ $p->id_user }}" @selected((int) ($filter['pengguna'] ?? 0) === $p->id_user)>{{ $p->nama }} ({{ $p->role_label }})</option>
                    @endforeach
                </select>
            </div>
            <div class="fb-actions">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                <a href="{{ route('monitoring.index') }}" class="btn btn-light" title="Reset filter" aria-label="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<div class="card table-card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h6><i class="bi bi-person-badge me-2 text-navy"></i>Kinerja Petugas</h6>
        <span class="small text-muted">{{ \App\Support\Tanggal::indo($awal) }} – {{ \App\Support\Tanggal::indo($akhir) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Petugas</th><th>Status Akun</th><th class="text-center">Total</th><th class="text-center">Selesai</th><th class="text-center">Proses</th><th class="text-center">Pending</th><th style="min-width:160px">Penyelesaian</th><th>Logbook Terakhir</th><th>Login Terakhir</th><th></th></tr></thead>
            <tbody>
            @forelse ($petugas as $p)
                @php
                    $r = $rekap[$p->nama] ?? ['total' => 0, 'selesai' => 0, 'proses' => 0, 'pending' => 0, 'terakhir' => null];
                    $pct = $r['total'] ? round($r['selesai'] / $r['total'] * 100) : 0;
                    $login = $loginTerakhir[$p->id_user] ?? null;
                @endphp
                <tr>
                    <td><div class="d-flex align-items-center gap-2"><x-avatar :user="$p" size="sm" /><div><div class="fw-semibold">{{ $p->nama }}</div><div class="small text-muted">{{ $p->unit_kerja ?: '-' }}</div></div></div></td>
                    <td><x-user-status-badge :user="$p" /></td>
                    <td class="text-center fw-bold">{{ $r['total'] }}</td>
                    <td class="text-center text-success">{{ $r['selesai'] }}</td>
                    <td class="text-center text-primary">{{ $r['proses'] }}</td>
                    <td class="text-center text-warning">{{ $r['pending'] }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="progress flex-grow-1" style="height:7px"><div class="progress-bar bg-success" style="width:{{ $pct }}%"></div></div>
                            <span class="small text-muted">{{ $pct }}%</span>
                        </div>
                    </td>
                    <td class="small text-nowrap">{{ $r['terakhir'] ? \App\Support\Tanggal::indo($r['terakhir']) : '-' }}</td>
                    <td class="small text-nowrap">{{ $login ? \Illuminate\Support\Carbon::parse($login)->diffForHumans() : '-' }}</td>
                    <td class="text-end"><a href="{{ route('logbook.index', ['petugas' => $p->nama, 'tanggal_awal' => $awal, 'tanggal_akhir' => $akhir]) }}" class="btn btn-sm btn-light btn-icon" title="Lihat logbook"><i class="bi bi-journal-text"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="10"><x-empty-state icon="bi-person-x" title="Belum ada petugas terdaftar" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="card table-card">
    <div class="card-header"><h6><i class="bi bi-activity me-2 text-navy"></i>Riwayat Aktivitas Sistem</h6></div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Aktivitas</th></tr></thead>
            <tbody>
            @forelse ($activities as $a)
                <tr>
                    <td class="small text-nowrap">{{ \App\Support\Tanggal::indo($a->waktu, true) }}</td>
                    <td class="fw-semibold">{{ $a->user->nama ?? 'Pengguna terhapus' }}</td>
                    <td class="small">{{ $a->user?->role_label ?? '-' }}</td>
                    <td>{{ $a->aktivitas }}</td>
                </tr>
            @empty
                <tr><td colspan="4"><x-empty-state icon="bi-clock-history" title="Belum ada aktivitas pada periode ini" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($activities->hasPages())
        <div class="card-body border-top">{{ $activities->links() }}</div>
    @endif
</div>
@endsection
