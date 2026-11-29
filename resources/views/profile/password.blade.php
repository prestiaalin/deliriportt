@extends('layouts.app')
@section('title', 'Ubah Password')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-6">
        <form method="POST" action="{{ route('profile.password.update') }}" class="card" data-once>
            @csrf @method('PUT')
            <div class="card-header"><h6><i class="bi bi-shield-lock me-2 text-navy"></i>Ubah Password</h6></div>
            <div class="card-body">
                <div class="alert alert-info small"><i class="bi bi-info-circle me-1"></i>Gunakan minimal 8 karakter, kombinasi huruf dan angka. Password disimpan terenkripsi (hash).</div>
                @php
                    $kolom = [
                        ['password_lama', 'Password Lama', 'current-password'],
                        ['password_baru', 'Password Baru', 'new-password'],
                        ['password_baru_confirmation', 'Konfirmasi Password Baru', 'new-password'],
                    ];
                @endphp
                @foreach ($kolom as [$nama, $label, $ac])
                    <div class="mb-3">
                        <label class="form-label required" for="{{ $nama }}">{{ $label }}</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" id="{{ $nama }}" name="{{ $nama }}" autocomplete="{{ $ac }}" class="form-control @error($nama) is-invalid @enderror" required>
                            <button class="input-group-text" type="button" data-dp-password="{{ $nama }}"><i class="bi bi-eye"></i></button>
                            @error($nama)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3">
                <a href="{{ route('profile.show') }}" class="btn btn-light">Batal</a>
                <button class="btn btn-primary"><i class="bi bi-check2-circle me-1"></i>Simpan Password</button>
            </div>
        </form>
    </div>
</div>
@endsection
