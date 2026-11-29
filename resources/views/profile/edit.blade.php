@extends('layouts.app')
@section('title', 'Edit Profil')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('profile.show') }}" class="text-decoration-none">Profil</a></li>
    <li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card text-center">
            <div class="card-body p-4">
                <div id="fotoPreview" class="mb-3"><x-avatar :user="$user" size="lg" /></div>
                <div class="small text-muted">JPG, PNG, atau WEBP · maks. 2 MB</div>
                @if ($user->foto)
                    <form method="POST" action="{{ route('profile.photo.destroy') }}" class="mt-3" data-confirm="Hapus foto profil?">
                        @csrf @method('DELETE')
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash me-1"></i>Hapus Foto</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card" data-once>
            @csrf @method('PUT')
            <div class="card-header"><h6><i class="bi bi-pencil-square me-2 text-navy"></i>Edit Profil</h6></div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label required" for="nama">Nama Lengkap</label>
                        <input id="nama" name="nama" value="{{ old('nama', $user->nama) }}" maxlength="150" class="form-control @error('nama') is-invalid @enderror" required>
                        @error('nama')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @if ($user->isPetugas())<div class="form-text">Logbook Anda akan otomatis mengikuti nama baru.</div>@endif
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required" for="username">Username</label>
                        <input id="username" name="username" value="{{ old('username', $user->username) }}" maxlength="80" autocomplete="username" class="form-control @error('username') is-invalid @enderror" required>
                        @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <div class="form-text">Huruf, angka, strip, dan garis bawah. Minimal 4 karakter.</div>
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
                    <div class="col-12">
                        <label class="form-label" for="foto">Foto Profil</label>
                        <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp" class="form-control @error('foto') is-invalid @enderror">
                        @error('foto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
            <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3">
                <a href="{{ route('profile.show') }}" class="btn btn-light">Batal</a>
                <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Profil</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('foto').addEventListener('change', function () {
    const f = this.files[0];
    if (!f || !/^image\//.test(f.type)) return;
    const img = document.createElement('img');
    img.className = 'avatar avatar-lg';
    img.alt = 'Pratinjau foto baru';
    img.src = URL.createObjectURL(f);
    const box = document.getElementById('fotoPreview');
    box.innerHTML = '';
    box.appendChild(img);
});
</script>
@endpush
