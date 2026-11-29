<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 · Akses Ditolak</title>
    @include('partials.head-assets')
</head>
<body>
<div class="error-page">
    <div>
        <div class="code">403</div>
        <h4 class="mt-2">Akses Ditolak</h4>
        <p class="text-muted">{{ $exception->getMessage() ?: 'Anda tidak memiliki hak akses ke halaman ini.' }}</p>
        <div class="d-flex justify-content-center gap-2">
            <a href="{{ url()->previous() }}" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
            <a href="{{ route('dashboard') }}" class="btn btn-primary"><i class="bi bi-house me-1"></i>Dashboard</a>
        </div>
    </div>
</div>
</body>
</html>
