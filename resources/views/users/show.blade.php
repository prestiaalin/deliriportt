@extends('layouts.app')
@section('title', 'Detail Petugas')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}" class="text-decoration-none">Akun Petugas</a></li>
    <li class="breadcrumb-item active">{{ $user->nama }}</li>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card text-center">
            <div class="card-body p-4">
                <x-avatar :user="$user" size="lg" class="mb-3" />
                <h5 class="mb-0">{{ $user->nama }}</h5>
                <div class="text-muted small mb-2">{{ '@'.$user->username }}</div>
                <div class="d-flex justify-content-center gap-2 mb-3">
                    <span class="badge rounded-pill text-bg-primary">{{ $user->role_label }}</span>
                    <x-user-status-badge :user="$user" />
                </div>
                <dl class="detail-list text-start mb-0">
                    <dt>Email</dt><dd>{{ $user->email ?: '-' }}</dd>
                    <dt>No. HP</dt><dd>{{ $user->no_hp ?: '-' }}</dd>
                    <dt>Unit Kerja</dt><dd>{{ $user->unit_kerja ?: '-' }}</dd>
                    <dt>Terdaftar</dt><dd class="mb-0">{{ $user->created_at ? \App\Support\Tanggal::indo($user->created_at) : '-' }}</dd>
                </dl>
                <a href="{{ route('users.edit', $user) }}" class="btn btn-primary w-100 mt-3"><i class="bi bi-pencil me-1"></i>Edit Akun / Reset Password</a>
                @if ($user->statusKey() === 'aktif')
                    <form method="POST" action="{{ route('users.status', $user) }}" class="mt-2" data-confirm="Nonaktifkan akun {{ $user->nama }}?">
                        @csrf @method('PATCH')<input type="hidden" name="status" value="nonaktif">
                        <button class="btn btn-outline-warning w-100"><i class="bi bi-slash-circle me-1"></i>Nonaktifkan Akun</button>
                    </form>
                @elseif ($user->statusKey() === 'nonaktif')
                    <form method="POST" action="{{ route('users.status', $user) }}" class="mt-2" data-confirm="Aktifkan kembali akun {{ $user->nama }}?">
                        @csrf @method('PATCH')<input type="hidden" name="status" value="aktif">
                        <button class="btn btn-outline-success w-100"><i class="bi bi-check-circle me-1"></i>Aktifkan Akun</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card table-card mb-3">
                <div class="card-header d-flex justify-content-between"><h6><i class="bi bi-journal-text me-2 text-navy"></i>Logbook Terbaru</h6>
                    <a class="small text-decoration-none" href="{{ route('logbook.index', ['petugas' => $user->nama]) }}">Lihat semua</a></div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>ID</th><th>Tanggal</th><th>Aktivitas</th><th>Status</th></tr></thead>
                        <tbody>
                        @forelse ($logbooks as $l)
                            <tr>
                                <td><a href="{{ route('logbook.show', $l) }}" class="code-pill text-decoration-none">{{ $l->kode }}</a></td>
                                <td class="text-nowrap">{{ \App\Support\Tanggal::indo($l->tanggal) }}</td>
                                <td><div class="text-clamp-2">{{ $l->aktivitas }}</div></td>
                                <td><x-status-badge :status="$l->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><x-empty-state title="Belum ada logbook" /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        <div class="card">
            <div class="card-header"><h6><i class="bi bi-activity me-2 text-navy"></i>Riwayat Aktivitas</h6></div>
            <div class="card-body">
                <ul class="timeline">
                    @forelse ($activities as $a)
                        <li><div class="small fw-semibold">{{ $a->aktivitas }}</div><div class="t-time">{{ \App\Support\Tanggal::indo($a->waktu, true) }}</div></li>
                    @empty
                        <li class="text-muted small">Belum ada aktivitas.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
