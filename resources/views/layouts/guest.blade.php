<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0a2140">
    <title>@yield('title', 'Masuk') · AeroTrack</title>
    <link rel="icon" href="{{ asset('assets/logo-bandara.jpeg') }}">
    {{-- Tandai JS aktif lebih awal agar animasi tidak berkedip; auth.js akan mencabutnya bila library gagal dimuat --}}
    <script>document.documentElement.classList.add('js');</script>
    @include('partials.head-assets')
    <link href="{{ asset('assets/css/auth.css') }}?v=2.0" rel="stylesheet">
</head>
<body class="lg-body">
<div class="lg-wrap">

    {{-- ============ PANEL KIRI : IDENTITAS SISTEM ============ --}}
    <aside class="lg-hero">
        <span class="lg-orb o1" aria-hidden="true"></span>
        <span class="lg-orb o2" aria-hidden="true"></span>
        <span class="lg-orb o3" aria-hidden="true"></span>
        <div class="lg-hero-inner">
            <div class="lg-topline">
                <span class="lg-pill"><span class="lg-dot"></span>Unit Airport Technical</span>
            </div>

            <div class="lg-brand">
                <span class="lg-brand-ic"><i class="bi bi-airplane"></i></span>
                <div class="lg-brand-text">
                    <small>Bandar Udara SMB II</small>
                    <strong>Airport Technical</strong>
                </div>
                {{-- Pesawat melintas dari kanan ke kiri di samping tulisan Bandar Udara SMB II --}}
                <div class="lg-flight" aria-hidden="true">
                    <span class="lg-route"></span>
                    <span class="lg-jet"><i class="bi bi-airplane-fill"></i></span>
                </div>
            </div>

            <h1 class="lg-title" aria-label="AeroTrack"><span class="lg-t1">Aero</span><span class="lg-t2">Track</span></h1>
            <p class="lg-subtitle" data-split-title>Airport Activity Tracking System</p>
            <span class="lg-rule" aria-hidden="true"></span>
            <p class="lg-lead">Pencatatan, pemantauan, dan pelaporan aktivitas teknis kebandarudaraan secara terintegrasi dan real-time.</p>

            @yield('hero-stats')

            <div class="lg-copy">&copy; {{ date('Y') }} Unit Airport Technical — Bandar Udara Internasional Sultan Mahmud Badaruddin II Palembang</div>
        </div>
        <i class="bi bi-airplane-fill lg-plane" aria-hidden="true"></i>
    </aside>

    {{-- ============ PANEL KANAN : FORM ============ --}}
    <main class="lg-main">
        <span class="lg-blob b1" aria-hidden="true"></span>
        <span class="lg-blob b2" aria-hidden="true"></span>
        <section class="lg-stage">
            <div class="lg-card" data-m="card">
                <div class="lg-card-head">
                    <img src="{{ asset('assets/logo-bandara.jpeg') }}" alt="Logo Bandar Udara" class="lg-logo">
                </div>
                @yield('content')
            </div>
        </section>

        @hasSection('auth-info')
            <section class="lg-info">
                @yield('auth-info')
            </section>
        @endif

        <footer class="lg-foot">&copy; {{ date('Y') }} AeroTrack &middot; Unit Airport Technical</footer>
    </main>
</div>

{{-- Tempat modal (tingkat <body>, di luar kartu) --}}
@yield('modals')

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="{{ asset('assets/js/deliriport.js') }}"></script>

{{-- GSAP + ScrollTrigger, Lenis, Motion (semua dipin ke versi tertentu) --}}
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/lenis@1.1.20/dist/lenis.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/motion@11.18.2/dist/motion.js"></script>
<script src="{{ asset('assets/js/auth.js') }}?v=2.0"></script>
</body>
</html>
