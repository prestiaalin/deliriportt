@extends('layouts.guest')
@section('title', 'Daftar Petugas')

@section('content')
    <a href="{{ route('login') }}" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Kembali ke login</a>
    <h2 class="mt-2">Pendaftaran Petugas</h2>
    <p class="text-muted mb-4">Akun baru akan aktif setelah disetujui Supervisor.</p>

    @include('partials.alerts')

    <form method="POST" action="{{ route('register.post') }}" data-once>
        @csrf
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label required" for="nama">Nama Lengkap</label>
                <input class="form-control @error('nama') is-invalid @enderror" id="nama" name="nama" value="{{ old('nama') }}" maxlength="150" required>
                @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label required" for="username">Username</label>
                <input class="form-control @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" maxlength="80" required>
                @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label required" for="email">Email</label>
                <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email') }}" required>
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label required" for="no_hp">No. HP</label>
                <input class="form-control @error('no_hp') is-invalid @enderror" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" required>
                @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label required" for="unit_kerja">Unit Kerja</label>
                <input class="form-control @error('unit_kerja') is-invalid @enderror" id="unit_kerja" name="unit_kerja" value="{{ old('unit_kerja', 'Unit Airport Technical') }}" required>
                @error('unit_kerja')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6">
                <label class="form-label required" for="password">Password</label>
                <div class="input-group">
                    <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" minlength="8" required>
                    <button class="input-group-text" type="button" data-dp-password="password"><i class="bi bi-eye"></i></button>
                </div>
                <div class="form-text">Minimal 8 karakter.</div>
            </div>
            <div class="col-sm-6">
                <label class="form-label required" for="password_confirmation">Konfirmasi Password</label>
                <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" required>
            </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 btn-login mt-4"><i class="bi bi-person-plus me-2"></i>Daftar</button>
    </form>
@endsection
