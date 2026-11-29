<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Logbook;
use App\Models\User;
use App\Support\LogbookStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pemantauan aktivitas petugas (Supervisor & Admin).
 */
class MonitoringController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'tanggal_awal' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_awal'],
            'pengguna' => ['nullable', 'integer'],
        ]);

        $awal = $filter['tanggal_awal'] ?? now()->startOfMonth()->toDateString();
        $akhir = $filter['tanggal_akhir'] ?? now()->toDateString();

        $petugas = User::role('petugas')->orderBy('nama')->get();

        // Rekap logbook per petugas pada periode terpilih (1 query)
        $rows = Logbook::query()
            ->whereDate('tanggal', '>=', $awal)->whereDate('tanggal', '<=', $akhir)
            ->get(['petugas', 'status', 'tanggal']);

        $rekap = [];
        foreach ($rows as $r) {
            $n = $r->petugas;
            $rekap[$n] ??= ['total' => 0, 'selesai' => 0, 'proses' => 0, 'pending' => 0, 'terakhir' => null];
            $rekap[$n]['total']++;
            $k = LogbookStatus::key($r->status);
            if (isset($rekap[$n][$k])) {
                $rekap[$n][$k]++;
            }
            if (! $rekap[$n]['terakhir'] || $r->tanggal->gt($rekap[$n]['terakhir'])) {
                $rekap[$n]['terakhir'] = $r->tanggal;
            }
        }

        // Login terakhir tiap pengguna
        $loginTerakhir = ActivityLog::query()
            ->selectRaw('id_user, MAX(waktu) as terakhir')
            ->where('aktivitas', 'like', 'Login%')
            ->groupBy('id_user')->pluck('terakhir', 'id_user');

        $activities = ActivityLog::with('user')
            ->when($filter['pengguna'] ?? null, fn ($q, $id) => $q->where('id_user', $id))
            ->whereDate('waktu', '>=', $awal)->whereDate('waktu', '<=', $akhir)
            ->orderByDesc('waktu')->orderByDesc('id_activity')
            ->paginate(15)->withQueryString();

        $pengguna = User::orderBy('nama')->get(['id_user', 'nama', 'role']);

        return view('monitoring.index', compact(
            'petugas', 'rekap', 'loginTerakhir', 'activities', 'pengguna', 'awal', 'akhir', 'filter'
        ));
    }
}
