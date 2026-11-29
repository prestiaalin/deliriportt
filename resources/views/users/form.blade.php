@extends('layouts.app')
@section('title', 'Edit Akun Petugas')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('users.index') }}" class="text-decoration-none">Akun Petugas</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<form method="POST" action="{{ route('users.update', $user) }}" data-once>
    @csrf
    @method('PUT')
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header"><h6><i class="bi bi-person-vcard me-2 text-navy"></i>Data Petugas</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required" for="nama">Nama Lengkap</label>
                            <input id="nama" name="nama" value="{{ old('nama', $user->nama) }}" maxlength="150" class="form-control @error('nama') is-invalid @enderror" required>
                            @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="username">Username</label>
                            <input id="username" name="username" value="{{ old('username', $user->username) }}" maxlength="80" class="form-control @error('username') is-invalid @enderror" required>
                            @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="email">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="no_hp">No. HP</label>
                            <input id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}" class="form-control @error('no_hp') is-invalid @enderror">
                            @error('no_hp')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="unit_kerja">Unit Kerja</label>
                            <input id="unit_kerja" name="unit_kerja" value="{{ old('unit_kerja', $user->unit_kerja) }}" class="form-control @error('unit_kerja') is-invalid @enderror">
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h6><i class="bi bi-shield-lock me-2 text-navy"></i>Status Akun</h6></div>
                <div class="card-body">
                    <div class="small text-muted mb-3">Role: <strong>Petugas</strong></div>
                    <label class="form-label required" for="status">Status Akun</label>
                    <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                        @foreach (\App\Models\User::STATUSES as $k => $v)
                            <option value="{{ $k }}" @selected(old('status', $user->statusKey()) === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h6><i class="bi bi-key me-2 text-navy"></i>Reset Password</h6></div>
                <div class="card-body">
                    <p class="small text-muted">Kosongkan jika password tidak diubah.</p>
                    <label class="form-label" for="password">Password</label>
                    <div class="input-group mb-3">
                        <input type="password" id="password" name="password" minlength="8" class="form-control @error('password') is-invalid @enderror"  autocomplete="new-password">
                        <button class="input-group-text" type="button" data-dp-password="password"><i class="bi bi-eye"></i></button>
                    </div>
                    <label class="form-label" for="password_confirmation">Konfirmasi Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" class="form-control"  autocomplete="new-password">
                    <div class="form-text">Minimal 8 karakter. Disimpan dalam bentuk hash.</div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-3">
        <a href="{{ route('users.index') }}" class="btn btn-light">Batal</a>
        <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
    </div>
</form>
@endsection
