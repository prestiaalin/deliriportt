<?php

namespace App\Http\Controllers;

use App\Models\Dokumentasi;
use App\Models\Logbook;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DokumentasiController extends Controller
{
    /** Galeri dokumentasi: Supervisor melihat semua, Petugas hanya miliknya. */
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'tanggal_awal' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_awal'],
            'petugas' => ['nullable', 'string', 'max:150'],
        ]);

        $user = $request->user();

        $logIds = Logbook::query()->visibleTo($user)->filter($filter)->select('id_logbook');

        $fotos = Dokumentasi::with('logbook')
            ->whereIn('id_logbook', $logIds)
            ->orderByDesc('id_dokumentasi')
            ->paginate(24)->withQueryString();

        $petugasList = $user->isPetugas() ? collect() : User::role('petugas')->orderBy('nama')->pluck('nama');

        return view('dokumentasi.index', compact('fotos', 'filter', 'petugasList'));
    }

    /** Hapus satu foto dokumentasi (hanya Petugas pemilik logbook). */
    public function destroy(Request $request, Dokumentasi $dokumentasi): RedirectResponse
    {
        $user = $request->user();
        $log = $dokumentasi->logbook;

        if (! $user->isPetugas() || ! ($log && $log->isOwnedBy($user))) {
            abort(403, 'Anda tidak memiliki hak untuk menghapus foto ini.');
        }

        $path = $dokumentasi->full_path;
        $dokumentasi->delete();
        if (is_file($path)) {
            @unlink($path);
        }

        Activity::log('Menghapus foto dokumentasi pada logbook ID '.$dokumentasi->id_logbook);

        return back()->with('success', 'Foto dokumentasi berhasil dihapus.');
    }
}
