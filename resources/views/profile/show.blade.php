@extends('layouts.app')
@section('title', 'Profil Saya')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card text-center">
            <div class="card-body p-4">
                <x-avatar :user="$user" size="lg" class="mb-3" />
                <h5 class="mb-0">{{ $user->nama }}</h5>
                <div class="text-muted small mb-2">{{ '@'.$user->username }}</div>
                <div class="d-flex justify-content-center gap-2">
                    <span class="badge rounded-pill text-bg-primary">{{ $user->role_label }}</span>
                    <x-user-status-badge :user="$user" />
                </div>
                <div class="d-grid gap-2 mt-4">
                    <a href="{{ route('profile.edit') }}" class="btn btn-primary"><i class="bi bi-pencil-square me-1"></i>Edit Profil</a>
                    <a href="{{ route('profile.password') }}" class="btn btn-outline-primary"><i class="bi bi-shield-lock me-1"></i>Ubah Password</a>
                </div>
            </div>
        </div>

        @if ($user->isPetugas())
            <div class="card mt-3">
                <div class="card-body">
                    <div class="small-label mb-3">Ringkasan Logbook Saya</div>
                    <div class="row text-center g-0">
                        <div class="col"><div class="fs-4 fw-bold text-navy">{{ $statistik['total'] }}</div><div class="small text-muted">Total</div></div>
                        <div class="col border-start"><div class="fs-4 fw-bold text-success">{{ $statistik['selesai'] }}</div><div class="small text-muted">Selesai</div></div>
                        <div class="col border-start"><div class="fs-4 fw-bold text-primary">{{ $statistik['proses'] }}</div><div class="small text-muted">Proses</div></div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-header"><h6><i class="bi bi-person-vcard me-2 text-navy"></i>Informasi Akun</h6></div>
            <div class="card-body">
                <dl class="row detail-list mb-0">
                    <div class="col-md-6"><dt>Nama Lengkap</dt><dd>{{ $user->nama }}</dd></div>
                    <div class="col-md-6"><dt>Username</dt><dd>{{ $user->username }}</dd></div>
                    <div class="col-md-6"><dt>Email</dt><dd>{{ $user->email ?: '-' }}</dd></div>
                    <div class="col-md-6"><dt>No. HP</dt><dd>{{ $user->no_hp ?: '-' }}</dd></div>
                    <div class="col-md-6"><dt>Unit Kerja</dt><dd>{{ $user->unit_kerja ?: '-' }}</dd></div>
                    <div class="col-md-6"><dt>Terdaftar Sejak</dt><dd>{{ $user->created_at ? \App\Support\Tanggal::indo($user->created_at) : '-' }}</dd></div>
                </dl>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h6><i class="bi bi-clock-history me-2 text-navy"></i>Aktivitas Terakhir Saya</h6></div>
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
