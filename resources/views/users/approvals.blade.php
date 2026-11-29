@extends('layouts.app')
@section('title', 'Persetujuan Pendaftaran')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}" class="text-decoration-none">Akun Petugas</a></li>
    <li class="breadcrumb-item active">Persetujuan Pendaftaran</li>
@endsection

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="mb-0">Pendaftaran Petugas Baru</h5>
        <div class="text-muted small">{{ $pending->count() }} pendaftaran menunggu keputusan Supervisor</div>
    </div>
    <a href="{{ route('users.index') }}" class="btn btn-light"><i class="bi bi-people me-1"></i>Semua Akun Petugas</a>
</div>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead>
            <tr>
                <th>Pendaftar</th>
                <th>Username</th>
                <th>Kontak</th>
                <th>Unit Kerja</th>
                <th>Tanggal Daftar</th>
                <th class="text-end">Keputusan</th>
            </tr>
            </thead>
            <tbody>
            @forelse ($pending as $u)
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <x-avatar :user="$u" />
                            <div class="fw-semibold">{{ $u->nama }}</div>
                        </div>
                    </td>
                    <td>{{ $u->username }}</td>
                    <td class="small">{{ $u->email ?: '-' }}<div class="text-muted">{{ $u->no_hp ?: '' }}</div></td>
                    <td class="small">{{ $u->unit_kerja ?: '-' }}</td>
                    <td class="small text-nowrap">{{ $u->created_at ? \App\Support\Tanggal::indo($u->created_at, true) : '-' }}</td>
                    <td class="text-end text-nowrap">
                        <form method="POST" action="{{ route('users.status', $u) }}" class="d-inline" data-confirm="Setujui pendaftaran {{ $u->nama }}?">
                            @csrf @method('PATCH')<input type="hidden" name="status" value="aktif">
                            <button class="btn btn-sm btn-success"><i class="bi bi-check-lg me-1"></i>Setujui</button>
                        </form>
                        <form method="POST" action="{{ route('users.reject', $u) }}" class="d-inline" data-confirm="Tolak pendaftaran {{ $u->nama }}? Data pendaftaran akan dihapus.">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Tolak</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty-state icon="bi-person-check" title="Tidak ada pendaftaran yang menunggu" text="Pendaftaran baru dari petugas akan muncul di sini." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
