@extends('layouts.app')
@section('title', 'Akun Petugas')

@section('content')
<div class="row g-3 mb-3">
    @php
        $kartu = [
            ['Total Petugas', $jumlah['total'], 'bi-people', 'navy', null],
            ['Aktif', $jumlah['aktif'], 'bi-person-check', 'green', 'aktif'],
            ['Menunggu Persetujuan', $jumlah['menunggu'], 'bi-hourglass-split', 'gold', 'menunggu'],
            ['Nonaktif', $jumlah['nonaktif'], 'bi-person-x', 'blue', 'nonaktif'],
        ];
    @endphp
    @foreach ($kartu as [$label, $nilai, $ikon, $warna, $st])
        <div class="col-6 col-xl-3">
            <x-stat-card :label="$label" :value="$nilai" :icon="$ikon" :color="$warna" :url="route('users.index', $st ? ['status' => $st] : [])" />
        </div>
    @endforeach
</div>

<div class="card table-card">
    <div class="card-header">
        <form method="GET" class="filter-bar fb-inline">
            <div class="fb-field fb-search">
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="search" name="cari" value="{{ $f['cari'] ?? '' }}" class="form-control" placeholder="Cari nama, username, email, unit...">
                </div>
            </div>
            <div class="fb-field">
                <select name="status" class="form-select">
                    <option value="">Semua status</option>
                    @foreach (\App\Models\User::STATUSES as $k => $v)
                        <option value="{{ $k }}" @selected(($f['status'] ?? '') === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fb-actions">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="{{ route('users.index') }}" class="btn btn-light" title="Reset filter" aria-label="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead><tr><th>Petugas</th><th>Username</th><th>Kontak</th><th>Unit Kerja</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            @forelse ($users as $u)
                                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <x-avatar :user="$u" />
                            <div>
                                <a href="{{ route('users.show', $u) }}" class="fw-semibold text-decoration-none">{{ $u->nama }}</a>
                                <div class="small text-muted">Terdaftar {{ $u->created_at ? \App\Support\Tanggal::indo($u->created_at) : '-' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>{{ $u->username }}</td>
                    <td class="small">{{ $u->email ?: '-' }}<div class="text-muted">{{ $u->no_hp ?: '' }}</div></td>
                    <td class="small">{{ $u->unit_kerja ?: '-' }}</td>
                    <td><x-user-status-badge :user="$u" /></td>
                    <td class="text-end text-nowrap">
                        @if ($u->statusKey() === 'menunggu')
                            <form method="POST" action="{{ route('users.status', $u) }}" class="d-inline" data-confirm="Setujui pendaftaran {{ $u->nama }}?">
                                @csrf @method('PATCH')<input type="hidden" name="status" value="aktif">
                                <button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Setujui</button>
                            </form>
                            <form method="POST" action="{{ route('users.reject', $u) }}" class="d-inline" data-confirm="Tolak pendaftaran {{ $u->nama }}? Data pendaftaran akan dihapus.">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Tolak</button>
                            </form>
                        @elseif ($u->statusKey() === 'aktif')
                            <form method="POST" action="{{ route('users.status', $u) }}" class="d-inline" data-confirm="Nonaktifkan akun {{ $u->nama }}?">
                                @csrf @method('PATCH')<input type="hidden" name="status" value="nonaktif">
                                <button class="btn btn-sm btn-light btn-icon text-warning" data-bs-toggle="tooltip" title="Nonaktifkan"><i class="bi bi-slash-circle"></i></button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('users.status', $u) }}" class="d-inline" data-confirm="Aktifkan kembali akun {{ $u->nama }}?">
                                @csrf @method('PATCH')<input type="hidden" name="status" value="aktif">
                                <button class="btn btn-sm btn-light btn-icon text-success" data-bs-toggle="tooltip" title="Aktifkan"><i class="bi bi-check-circle"></i></button>
                            </form>
                        @endif
                        <a href="{{ route('users.show', $u) }}" class="btn btn-sm btn-light btn-icon" data-bs-toggle="tooltip" title="Detail"><i class="bi bi-eye"></i></a>
                        <a href="{{ route('users.edit', $u) }}" class="btn btn-sm btn-light btn-icon" data-bs-toggle="tooltip" title="Edit / Reset password"><i class="bi bi-pencil"></i></a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state icon="bi-person-x" title="Petugas tidak ditemukan" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($users->hasPages())
        <div class="card-body border-top">{{ $users->links() }}</div>
    @endif
</div>
@endsection
