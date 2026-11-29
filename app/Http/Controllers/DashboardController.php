<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Dokumentasi;
use App\Models\Logbook;
use App\Models\User;
use App\Support\LogbookStatus;
use App\Support\Tanggal;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Dashboard berbeda untuk Petugas dan Supervisor.
 * Seluruh angka diambil langsung dari database.
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $role = $user->roleKey();

        // Query dasar logbook sesuai hak akses
        $base = fn () => Logbook::query()->visibleTo($user);

        $total = $base()->count();
        $selesai = $base()->statusKey('selesai')->count();
        $proses = $base()->statusKey('proses')->count();
        $pending = $base()->statusKey('pending')->count();
        $hariIni = $base()->whereDate('tanggal', today())->count();
        $menunggu = $role === 'supervisor' ? User::role('petugas')->status('menunggu')->count() : 0;

        $cards = match ($role) {
            'supervisor' => [
                ['label' => 'Total Petugas', 'value' => User::role('petugas')->count(), 'icon' => 'bi-person-badge', 'color' => 'navy',
                    'note' => User::role('petugas')->status('aktif')->count().' aktif', 'url' => route('users.index')],
                ['label' => 'Menunggu Persetujuan', 'value' => $menunggu, 'icon' => 'bi-hourglass-split', 'color' => 'gold',
                    'note' => $menunggu > 0 ? 'Perlu ditinjau' : 'Tidak ada pendaftar baru', 'url' => route('users.approvals')],
                ['label' => 'Total Logbook', 'value' => $total, 'icon' => 'bi-journal-text', 'color' => 'blue',
                    'note' => $hariIni.' entri hari ini', 'url' => route('logbook.index')],
                ['label' => 'Aktivitas Selesai', 'value' => $selesai, 'icon' => 'bi-check2-circle', 'color' => 'green',
                    'note' => $proses.' proses · '.$pending.' pending', 'url' => route('logbook.index', ['status' => 'selesai'])],
            ],
            default => [ // petugas
                ['label' => 'Logbook Saya', 'value' => $total, 'icon' => 'bi-journal-text', 'color' => 'navy',
                    'note' => $hariIni.' entri hari ini', 'url' => route('logbook.index')],
                ['label' => 'Selesai', 'value' => $selesai, 'icon' => 'bi-check2-circle', 'color' => 'green',
                    'note' => $this->persen($selesai, $total).' dari logbook saya', 'url' => route('logbook.index', ['status' => 'selesai'])],
                ['label' => 'Dalam Proses', 'value' => $proses, 'icon' => 'bi-arrow-repeat', 'color' => 'gold',
                    'note' => 'Perlu ditindaklanjuti', 'url' => route('logbook.index', ['status' => 'proses'])],
                ['label' => 'Pending', 'value' => $pending, 'icon' => 'bi-hourglass-split', 'color' => 'blue',
                    'note' => 'Menunggu dikerjakan', 'url' => route('logbook.index', ['status' => 'pending'])],
            ],
        };

        // Grafik 6 bulan terakhir (dihitung dari data asli)
        $chart = $this->grafikBulanan($base, 6);

        $statusChart = [
            'labels' => array_values(LogbookStatus::LABELS),
            'data' => [$pending, $proses, $selesai],
        ];

        $recentLogs = $base()->withCount('dokumentasi')
            ->orderByDesc('tanggal')->orderByDesc('id_logbook')->limit(6)->get();

        // Aktivitas sistem terbaru (petugas hanya aktivitasnya sendiri)
        $activities = ActivityLog::with('user')
            ->when($role === 'petugas', fn ($q) => $q->where('id_user', $user->id_user))
            ->orderByDesc('waktu')->orderByDesc('id_activity')->limit(6)->get();

        // Peringkat petugas paling aktif bulan ini (supervisor)
        $topPetugas = collect();
        if ($role !== 'petugas') {
            $topPetugas = Logbook::query()
                ->selectRaw('petugas, COUNT(*) as total')
                ->whereBetween('tanggal', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])
                ->groupBy('petugas')->orderByDesc('total')->limit(5)->get();
        }

        $totalFoto = $role === 'petugas'
            ? Dokumentasi::whereIn('id_logbook', $base()->select('id_logbook'))->count()
            : Dokumentasi::count();

        return view('dashboard.index', compact(
            'user', 'role', 'cards', 'chart', 'statusChart', 'recentLogs',
            'activities', 'topPetugas', 'totalFoto', 'hariIni', 'menunggu'
        ));
    }

    /** Jumlah logbook per bulan per status untuk N bulan terakhir. */
    private function grafikBulanan(callable $base, int $bulan): array
    {
        $mulai = now()->startOfMonth()->subMonths($bulan - 1);

        $rows = $base()->whereDate('tanggal', '>=', $mulai->toDateString())
            ->get(['tanggal', 'status']);

        $labels = [];
        $series = ['selesai' => [], 'proses' => [], 'pending' => []];
        $indeks = [];

        for ($i = 0; $i < $bulan; $i++) {
            $c = $mulai->copy()->addMonths($i);
            $indeks[$c->format('Y-m')] = $i;
            $labels[] = Tanggal::bulanSingkat($c);
            foreach ($series as $k => $_) {
                $series[$k][$i] = 0;
            }
        }

        foreach ($rows as $r) {
            $ym = Carbon::parse($r->tanggal)->format('Y-m');
            $k = LogbookStatus::key($r->status);
            if (isset($indeks[$ym], $series[$k])) {
                $series[$k][$indeks[$ym]]++;
            }
        }

        return ['labels' => $labels, 'series' => $series];
    }

    private function persen(int $a, int $b): string
    {
        return $b > 0 ? round($a / $b * 100).'%' : '0%';
    }
}
