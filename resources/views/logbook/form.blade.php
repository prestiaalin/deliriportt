@extends('layouts.app')
@php($edit = $log->exists)
@section('title', $edit ? 'Edit Logbook' : 'Tambah Logbook')
@section('breadcrumb')
    <li class="breadcrumb-item"><a href="{{ route('logbook.index') }}" class="text-decoration-none">Logbook</a></li>
    <li class="breadcrumb-item active">{{ $edit ? 'Edit '.$log->kode : 'Tambah' }}</li>
@endsection

@section('content')
@php($maksMb = config('deliriport.upload.maks_dokumentasi_kb') / 1024)
<form method="POST" enctype="multipart/form-data" data-once
      action="{{ $edit ? route('logbook.update', $log) : route('logbook.store') }}">
    @csrf
    @if ($edit) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><h6><i class="bi bi-journal-text me-2 text-navy"></i>Data Kegiatan</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required" for="tanggal">Tanggal Kegiatan</label>
                            <input type="date" id="tanggal" name="tanggal" max="{{ now()->toDateString() }}"
                                   value="{{ old('tanggal', $log->tanggal?->format('Y-m-d')) }}"
                                   class="form-control @error('tanggal') is-invalid @enderror" required>
                            @error('tanggal')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label required" for="status">Status Kegiatan</label>
                            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                                @foreach ($statusOptions as $k => $label)
                                    <option value="{{ $k }}" @selected(old('status', $log->status_key) === $k)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label required" for="lokasi">Lokasi</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" id="lokasi" name="lokasi" list="daftarLokasi" maxlength="255"
                                       value="{{ old('lokasi', $log->lokasi) }}" placeholder="Contoh: Terminal Keberangkatan, Apron, Runway"
                                       class="form-control @error('lokasi') is-invalid @enderror" required>
                            </div>
                            <datalist id="daftarLokasi">
                                @foreach ($lokasiList as $lk)<option value="{{ $lk }}">@endforeach
                            </datalist>
                            @error('lokasi')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label required" for="aktivitas">Uraian Aktivitas</label>
                            <textarea id="aktivitas" name="aktivitas" rows="7" maxlength="5000"
                                      class="form-control @error('aktivitas') is-invalid @enderror"
                                      placeholder="Jelaskan kegiatan teknis yang dilakukan..." required>{{ old('aktivitas', $log->aktivitas) }}</textarea>
                            @error('aktivitas')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Petugas</label>
                            <input class="form-control" value="{{ $log->petugas ?: auth()->user()->nama }}" disabled>
                            <div class="form-text">{{ $edit ? 'Pemilik logbook tidak dapat diubah.' : 'Diisi otomatis dari akun yang login.' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><h6><i class="bi bi-camera me-2 text-navy"></i>Dokumentasi Foto</h6></div>
                <div class="card-body">
                @if ($kelolaFoto)
                    <label class="drop-zone d-block" for="dokumentasi">
                        <i class="bi bi-cloud-arrow-up"></i>
                        <div class="fw-semibold mt-1">Klik atau seret foto ke sini</div>
                        <div class="small text-muted">JPG / PNG, maks. {{ $maksMb }} MB per foto, hingga {{ config('deliriport.upload.maks_jumlah_foto') }} foto</div>
                        <input type="file" id="dokumentasi" name="dokumentasi[]" class="visually-hidden"
                               accept="image/jpeg,image/png" multiple data-dp-preview="previewBaru" data-max-mb="{{ $maksMb }}">
                    </label>
                    @error('dokumentasi')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    @error('dokumentasi.*')<div class="text-danger small mt-2">{{ $message }}</div>@enderror

                    <div class="preview-grid mt-3" id="previewBaru"></div>

                @else
                    <div class="alert alert-info small mb-3">Foto dokumentasi hanya dapat ditambah atau dihapus oleh Petugas pemilik logbook. Anda dapat memeriksa foto di bawah ini.</div>
                @endif

                    @if ($edit && $log->dokumentasi->isNotEmpty())
                        @if ($kelolaFoto)<hr>@endif
                        <div class="small-label mb-2">Foto tersimpan ({{ $log->dokumentasi->count() }}){{ $kelolaFoto ? ' — centang untuk menghapus' : '' }}</div>
                        <div class="preview-grid">
                            @foreach ($log->dokumentasi as $d)
                                <div class="pv">
                                    <img src="{{ $d->url }}" alt="Foto" role="button" data-bs-toggle="modal" data-bs-target="#photoModal" data-src="{{ $d->url }}" data-title="{{ $log->kode }}">
                                    @if ($kelolaFoto)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="hapus_foto[]" value="{{ $d->id_dokumentasi }}" id="hf{{ $d->id_dokumentasi }}">
                                        <label class="form-check-label text-danger" for="hf{{ $d->id_dokumentasi }}">Hapus</label>
                                    </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-3">
        <a href="{{ $edit ? route('logbook.show', $log) : route('logbook.index') }}" class="btn btn-light">Batal</a>
        <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>{{ $edit ? 'Simpan Perubahan' : 'Simpan Logbook' }}</button>
    </div>
</form>
@endsection
