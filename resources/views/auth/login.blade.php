@extends('layouts.guest')
@section('title', 'Masuk')

@section('hero-stats')
    {{-- Angka diambil langsung dari database --}}
    <div class="lg-stats">
        <div class="lg-stat" data-m="card"><strong>{{ number_format($info['petugas'], 0, ',', '.') }}</strong><span>Petugas Aktif</span></div>
        <div class="lg-stat" data-m="card"><strong>{{ number_format($info['logbook'], 0, ',', '.') }}</strong><span>Entri Logbook</span></div>
        <div class="lg-stat" data-m="card"><strong>{{ number_format($info['selesai'], 0, ',', '.') }}</strong><span>Aktivitas Selesai</span></div>
    </div>
@endsection

@section('content')
    <div class="lg-heading">
        <h2>Masuk ke Akun Anda</h2>
        <p>Silakan masuk menggunakan akun yang telah terdaftar pada sistem.</p>
    </div>

    @include('partials.alerts')

    <form method="POST" action="{{ route('login.post') }}" data-once novalidate>
        @csrf
        <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" id="username" name="username" value="{{ old('username') }}"
                       class="form-control @error('username') is-invalid @enderror"
                       placeholder="Masukkan username" autocomplete="username" required autofocus>
            </div>
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" id="password" name="password"
                       class="form-control border-end-0 @error('password') is-invalid @enderror"
                       placeholder="Masukkan password" autocomplete="current-password" required>
                <button class="input-group-text lg-eye" type="button" data-dp-password="password" aria-label="Tampilkan password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>

        <div class="lg-row">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1" @checked(old('remember'))>
                <label class="form-check-label" for="remember">Ingat saya</label>
            </div>
            <a href="#" class="lg-link" data-bs-toggle="modal" data-bs-target="#lupaModal">Lupa password?</a>
        </div>

        <button type="submit" class="btn btn-primary w-100 btn-login">
            <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
        </button>
    </form>

    <p class="lg-register">Petugas baru? <a href="{{ route('register') }}" class="lg-link">Daftar akun di sini</a></p>
@endsection

{{-- Modal diletakkan DI LUAR kartu (langsung di level <body>) agar tidak terkunci oleh efek kaca/transform kartu --}}
@section('modals')
    {{-- Modal lupa password --}}
    <div class="modal fade" id="lupaModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" data-lenis-prevent>
            <div class="modal-content border-0 rounded-4">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-key me-2"></i>Lupa Password</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2">Demi keamanan, reset password dilakukan oleh <strong>Supervisor</strong>.</p>
                    <ol class="small text-muted mb-0">
                        <li>Hubungi Supervisor Unit Airport Technical.</li>
                        <li>Sampaikan username dan nama lengkap Anda.</li>
                        <li>Supervisor akan mengatur password baru melalui menu <em>Akun Petugas &rsaquo; Edit</em>.</li>
                        <li>Setelah login, segera ganti password melalui menu <em>Ubah Password</em>.</li>
                    </ol>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Mengerti</button>
                </div>
            </div>
        </div>
    </div>
@endsection
