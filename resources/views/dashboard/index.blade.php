@extends('layouts.app')
@section('title', 'Dashboard')
@section('heading', 'Dashboard '.$user->role_label)

@section('content')
{{-- Sambutan + info pengguna login --}}
<div class="card welcome-card mb-4">
    <div class="card-body p-4 d-flex flex-wrap align-items-center gap-4">
        <x-avatar :user="$user" size="lg" style="border:3px solid rgba(255,255,255,.3)" />
        <div class="flex-grow-1">
            <div class="small opacity-75">{{ now()->translatedFormat('l') }}, {{ \App\Support\Tanggal::indo(now()) }}</div>
            <h4 class="mb-1">Selamat datang, {{ $user->nama }}</h4>
            <div class="d-flex flex-wrap gap-2 mt-2">
                <span class="chip"><i class="bi bi-shield-check"></i>{{ $user->role_label }}</span>
                <span class="chip"><i class="bi bi-person"></i>{{ $user->username }}</span>
                @if ($user->unit_kerja)<span class="chip"><i class="bi bi-building"></i>{{ $user->unit_kerja }}</span>@endif
                <span class="chip"><i class="bi bi-images"></i>{{ number_format($totalFoto, 0, ',', '.') }} foto dokumentasi</span>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($role === 'petugas')
                <a href="{{ route('logbook.create') }}" class="btn btn-gold"><i class="bi bi-plus-lg me-1"></i>Tambah Logbook</a>
            @else
                <a href="{{ route('reports.index') }}" class="btn btn-gold"><i class="bi bi-file-earmark-pdf me-1"></i>Laporan</a>
            @endif
            <a href="{{ route('profile.show') }}" class="btn btn-outline-light"><i class="bi bi-person-gear me-1"></i>Profil</a>
        </div>
    </div>
</div>

@if ($role === 'supervisor' && $menunggu > 0)
    <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2 mb-4" role="alert">
        <i class="bi bi-hourglass-split"></i>
        <div class="flex-grow-1"><strong>{{ $menunggu }} pendaftaran petugas</strong> menunggu persetujuan Anda.</div>
        <a href="{{ route('users.approvals') }}" class="btn btn-sm btn-primary">Tinjau sekarang</a>
    </div>
@endif

{{-- Kartu statistik --}}
<div class="row g-3 mb-4">
    @foreach ($cards as $c)
        <div class="col-sm-6 col-xl-3">
            <x-stat-card :label="$c['label']" :value="$c['value']" :icon="$c['icon']" :color="$c['color']" :note="$c['note']" :url="$c['url']" />
        </div>
    @endforeach
</div>

{{-- Grafik --}}
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6><i class="bi bi-bar-chart-line me-2 text-navy"></i>Grafik Aktivitas Logbook</h6>
                <span class="small text-muted">6 bulan terakhir</span>
            </div>
            <div class="card-body"><div style="height:290px"><canvas id="chartBulanan"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header"><h6><i class="bi bi-pie-chart me-2 text-navy"></i>Komposisi Status</h6></div>
            <div class="card-body d-flex align-items-center justify-content-center">
                @if (array_sum($statusChart['data']) > 0)
                    <div style="height:260px;width:100%"><canvas id="chartStatus"></canvas></div>
                @else
                    <x-empty-state icon="bi-pie-chart" title="Belum ada data" />
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    {{-- Logbook terbaru --}}
    <div class="{{ $role === 'petugas' ? 'col-xl-8' : 'col-xl-8' }}">
        <div class="card table-card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6><i class="bi bi-clock-history me-2 text-navy"></i>{{ $role === 'petugas' ? 'Logbook Terbaru Saya' : 'Aktivitas Logbook Terbaru' }}</h6>
                <a href="{{ route('logbook.index') }}" class="btn btn-sm btn-light">Lihat semua</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>ID</th><th>Tanggal</th><th>Aktivitas</th>@if($role !== 'petugas')<th>Petugas</th>@endif<th>Status</th><th></th></tr></thead>
                    <tbody>
                    @forelse ($recentLogs as $l)
                        <tr>
                            <td><span class="code-pill">{{ $l->kode }}</span></td>
                            <td class="text-nowrap">{{ \App\Support\Tanggal::indo($l->tanggal) }}</td>
                            <td><div class="text-clamp-2" style="max-width:320px">{{ $l->aktivitas }}</div><div class="small text-muted"><i class="bi bi-geo-alt"></i> {{ $l->lokasi }}</div></td>
                            @if($role !== 'petugas')<td class="text-nowrap">{{ $l->petugas }}</td>@endif
                            <td><x-status-badge :status="$l->status" /></td>
                            <td class="text-end"><a href="{{ route('logbook.show', $l) }}" class="btn btn-sm btn-light btn-icon" title="Detail"><i class="bi bi-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty-state icon="bi-journal" title="Belum ada data logbook" /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- Aktivitas sistem / petugas teraktif --}}
    <div class="col-xl-4">
        @if ($role !== 'petugas')
            <div class="card mb-3">
                <div class="card-header"><h6><i class="bi bi-trophy me-2 text-gold"></i>Petugas Teraktif Bulan Ini</h6></div>
                <div class="card-body">
                    @forelse ($topPetugas as $i => $p)
                        <div class="d-flex align-items-center gap-2 {{ ! $loop->last ? 'mb-3' : '' }}">
                            <span class="avatar avatar-sm" style="background:{{ $i === 0 ? 'var(--dp-gold)' : 'var(--dp-navy)' }}">{{ $i + 1 }}</span>
                            <div class="flex-grow-1 text-truncate fw-semibold small">{{ $p->petugas }}</div>
                            <span class="badge text-bg-light">{{ $p->total }} logbook</span>
                        </div>
                    @empty
                        <x-empty-state icon="bi-person" title="Belum ada logbook bulan ini" />
                    @endforelse
                </div>
            </div>
        @endif

        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6><i class="bi bi-activity me-2 text-navy"></i>{{ $role === 'petugas' ? 'Aktivitas Saya' : 'Aktivitas Sistem' }}</h6>
                @if ($role !== 'petugas')<a href="{{ route('monitoring.index') }}" class="small text-decoration-none">Semua</a>@endif
            </div>
            <div class="card-body">
                <ul class="timeline">
                    @forelse ($activities as $a)
                        <li>
                            <div class="small fw-semibold">{{ $a->aktivitas }}</div>
                            <div class="t-time">{{ $a->user->nama ?? 'Pengguna terhapus' }} · {{ $a->waktu?->diffForHumans() }}</div>
                        </li>
                    @empty
                        <li class="text-muted small">Belum ada aktivitas tercatat.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
(function () {
    if (!window.Chart) return;
    Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;

    // Warna grafik mengikuti tema terang / gelap
    const warna = () => document.documentElement.getAttribute('data-bs-theme') === 'dark'
        ? { teks: '#9fb0c6', grid: '#22334b' }
        : { teks: '#6b7a90', grid: '#eef2f7' };
    Chart.defaults.color = warna().teks;
    const grafik = [];

    const bulanan = @json($chart);
    grafik.push(new Chart(document.getElementById('chartBulanan'), {
        type: 'bar',
        data: {
            labels: bulanan.labels,
            datasets: [
                { label: 'Selesai', data: bulanan.series.selesai, backgroundColor: '#2e9d6a', borderRadius: 6, maxBarThickness: 34 },
                { label: 'Proses', data: bulanan.series.proses, backgroundColor: '#2f80c9', borderRadius: 6, maxBarThickness: 34 },
                { label: 'Pending', data: bulanan.series.pending, backgroundColor: '#c9a14a', borderRadius: 6, maxBarThickness: 34 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } },
            scales: {
                x: { stacked: true, grid: { display: false } },
                y: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: warna().grid } }
            }
        }
    }));

    const el = document.getElementById('chartStatus');
    if (el) {
        const st = @json($statusChart);
        grafik.push(new Chart(el, {
            type: 'doughnut',
            data: { labels: st.labels, datasets: [{ data: st.data, backgroundColor: ['#c9a14a', '#2f80c9', '#2e9d6a'], borderWidth: 0 }] },
            options: { responsive: true, maintainAspectRatio: false, cutout: '68%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } } } }
        }));
    }

    document.addEventListener('dp:theme', function () {
        const w = warna();
        Chart.defaults.color = w.teks;
        grafik.forEach(function (c) {
            c.options.color = w.teks;
            if (c.options.scales && c.options.scales.x) {
                c.options.scales.x.ticks = Object.assign({}, c.options.scales.x.ticks, { color: w.teks });
                c.options.scales.y.ticks = Object.assign({}, c.options.scales.y.ticks, { color: w.teks });
                c.options.scales.y.grid = Object.assign({}, c.options.scales.y.grid, { color: w.grid });
            }
            c.options.plugins.legend.labels = Object.assign({}, c.options.plugins.legend.labels, { color: w.teks });
            c.update();
        });
    });
})();
</script>
@endpush
