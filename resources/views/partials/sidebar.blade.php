@php
    $role = $authUser->roleKey();
    $menunggu = $role === 'supervisor' ? \App\Models\User::role('petugas')->status('menunggu')->count() : 0;
    $aktif = fn (string ...$pola) => request()->routeIs(...$pola) ? 'active' : '';
@endphp
<aside class="dp-sidebar" id="dpSidebar">
    <a href="{{ route('dashboard') }}" class="brand">
        <span class="brand-logo"><i class="bi bi-airplane-engines"></i></span>
        <span class="brand-text">
            <strong>Aero<span>Track</span></strong>
            <small>Airport Technical</small>
        </span>
    </a>

    <nav class="nav-scroll">
        <div class="nav-section">Menu Utama</div>
        <a class="nav-link {{ $aktif('dashboard') }}" href="{{ route('dashboard') }}">
            <i class="bi bi-grid-1x2"></i> Dashboard
        </a>

        <div class="nav-section">Logbook</div>
        <a class="nav-link {{ $aktif('logbook.index', 'logbook.show', 'logbook.edit') }}" href="{{ route('logbook.index') }}">
            <i class="bi bi-journal-text"></i> {{ $role === 'petugas' ? 'Logbook Saya' : 'Data Logbook' }}
        </a>
        @if ($role === 'petugas')
            <a class="nav-link {{ $aktif('logbook.create') }}" href="{{ route('logbook.create') }}">
                <i class="bi bi-journal-plus"></i> Tambah Logbook
            </a>
        @endif
        <a class="nav-link {{ $aktif('dokumentasi.*') }}" href="{{ route('dokumentasi.index') }}">
            <i class="bi bi-images"></i> {{ $role === 'petugas' ? 'Dokumentasi Saya' : 'Dokumentasi' }}
        </a>

        @if ($role === 'supervisor')
            <a class="nav-link {{ $aktif('monitoring.*') }}" href="{{ route('monitoring.index') }}">
                <i class="bi bi-activity"></i> Monitoring Petugas
            </a>

            <div class="nav-section">Laporan</div>
            <a class="nav-link {{ $aktif('reports.*') }}" href="{{ route('reports.index') }}">
                <i class="bi bi-file-earmark-bar-graph"></i> Laporan & Cetak PDF
            </a>

            <div class="nav-section">Manajemen Petugas</div>
            <a class="nav-link {{ $aktif('users.approvals') }}" href="{{ route('users.approvals') }}">
                <i class="bi bi-person-check"></i> Persetujuan Pendaftaran
                @if ($menunggu > 0)
                    <span class="badge rounded-pill text-bg-warning">{{ $menunggu }}</span>
                @endif
            </a>
            <a class="nav-link {{ $aktif('users.index', 'users.show', 'users.edit') }}" href="{{ route('users.index') }}">
                <i class="bi bi-people"></i> Akun Petugas
            </a>
        @endif

        <div class="nav-section">Akun</div>
        <a class="nav-link {{ $aktif('profile.show', 'profile.edit') }}" href="{{ route('profile.show') }}">
            <i class="bi bi-person-circle"></i> Profil Saya
        </a>
        <a class="nav-link {{ $aktif('profile.password') }}" href="{{ route('profile.password') }}">
            <i class="bi bi-shield-lock"></i> Ubah Password
        </a>
        <form method="POST" action="{{ route('logout') }}" data-confirm="Keluar dari sistem?">
            @csrf
            <button type="submit" class="nav-link w-100 border-0 bg-transparent text-start">
                <i class="bi bi-box-arrow-left"></i> Keluar
            </button>
        </form>
    </nav>

    <div class="sidebar-foot">
        <span class="foot-text"><i class="bi bi-shield-check me-1"></i> Masuk sebagai <strong class="text-white">{{ $authUser->role_label }}</strong></span>

        {{-- Pengalih tema Terang / Gelap --}}
        <button type="button" class="dp-theme-toggle" data-dp-theme-toggle aria-pressed="false" aria-label="Ganti tema terang atau gelap" title="Beralih ke mode gelap">
            <i class="bi bi-sun" aria-hidden="true"></i>
            <i class="bi bi-moon-stars" aria-hidden="true"></i>
            <span class="knob" aria-hidden="true"><i class="bi bi-sun-fill k-sun"></i><i class="bi bi-moon-stars-fill k-moon"></i></span>
        </button>
    </div>
</aside>
