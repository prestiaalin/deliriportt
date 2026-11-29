<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · AeroTrack</title>
    <link rel="icon" href="{{ asset('assets/logo-bandara.jpeg') }}">
    {{-- Terapkan tema milik AKUN yang sedang login SEBELUM halaman digambar (tiap akun punya pilihan sendiri) --}}
    <script>try{var u='{{ auth()->id() ?? 'tamu' }}';document.documentElement.setAttribute('data-dp-user',u);if(localStorage.getItem('dp-theme:'+u)==='dark'){document.documentElement.setAttribute('data-bs-theme','dark');}}catch(e){}</script>
    @include('partials.head-assets')
    <link href="{{ asset('assets/css/theme.css') }}?v=1.0" rel="stylesheet">
    <link href="{{ asset('assets/css/premium.css') }}?v=1.0" rel="stylesheet">
    <link href="{{ asset('assets/css/tidy.css') }}?v=1.0" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php($authUser = auth()->user())

@include('partials.sidebar')
<div class="dp-backdrop" id="dpBackdrop"></div>

<div class="dp-main">
    @include('partials.topbar')

    <main class="dp-content">
        @include('partials.alerts')
        @yield('content')
    </main>

    <footer class="dp-footer d-flex flex-wrap justify-content-between gap-2">
        <span>&copy; {{ date('Y') }} Unit Airport Technical — Bandar Udara Internasional Sultan Mahmud Badaruddin II Palembang</span>
        <span>AeroTrack · Airport Activity Tracking System</span>
    </footer>
</div>

{{-- Modal preview foto dokumentasi (dipakai di beberapa halaman) --}}
<div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 overflow-hidden">
            <div class="modal-header">
                <h6 class="modal-title">Dokumentasi</h6>
                <div class="ms-auto d-flex gap-2">
                    <a class="btn btn-sm btn-light" data-download href="#" download><i class="bi bi-download me-1"></i>Unduh</a>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
            </div>
            <div class="modal-body bg-dark text-center p-0">
                <img src="" alt="Preview dokumentasi" class="img-fluid" style="max-height:78vh">
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/deliriport.js') }}"></script>
<script src="{{ asset('assets/js/theme.js') }}?v=1.0"></script>
@stack('scripts')
</body>
</html>
