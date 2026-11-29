<?php

namespace App\Http\Controllers;

use App\Models\Dokumentasi;
use App\Models\Logbook;
use App\Models\User;
use App\Support\Activity;
use App\Support\ImageUploader;
use App\Support\LogbookStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LogbookController extends Controller
{
    /** Daftar logbook + pencarian + filter tanggal/status/petugas. */
    public function index(Request $request): View
    {
        $user = $request->user();
        $filter = $this->filter($request);

        $logs = Logbook::query()
            ->visibleTo($user)
            ->filter($filter)
            ->with('dokumentasi')
            ->orderByDesc('tanggal')->orderByDesc('id_logbook')
            ->paginate(10)->withQueryString();

        $petugasList = $user->isPetugas() ? collect() : $this->daftarPetugas();

        return view('logbook.index', [
            'logs' => $logs,
            'filter' => $filter,
            'petugasList' => $petugasList,
            'statusOptions' => LogbookStatus::options(),
        ]);
    }

    public function create(): View
    {
        return view('logbook.form', [
            'log' => new Logbook(['tanggal' => today(), 'status' => LogbookStatus::dbValue('pending')]),
            'statusOptions' => LogbookStatus::options(),
            'lokasiList' => $this->daftarLokasi(),
            'petugasList' => collect(),
            'kelolaFoto' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $this->validasi($request);

        $fileTersimpan = [];

        try {
            $log = DB::transaction(function () use ($request, $data, $user, &$fileTersimpan) {
                $log = Logbook::create([
                    'tanggal' => $data['tanggal'],
                    'aktivitas' => $data['aktivitas'],
                    'lokasi' => $data['lokasi'],
                    'petugas' => $user->nama,
                    'status' => LogbookStatus::dbValue($data['status']),
                ]);

                $fileTersimpan = $this->simpanFoto($request, $log);

                return $log;
            });
        } catch (\Throwable $e) {
            $this->hapusFile($fileTersimpan);
            Log::error('Gagal menambahkan logbook: '.$e->getMessage());

            return back()->withInput()->with('error', 'Data logbook gagal disimpan. Silakan coba lagi.');
        }

        Activity::log('Menambahkan data logbook ID '.$log->id_logbook);

        return redirect()->route('logbook.show', $log)->with('success', 'Data logbook berhasil ditambahkan.');
    }

    public function show(Request $request, Logbook $logbook): View
    {
        $this->pastikanBolehLihat($request->user(), $logbook);

        $logbook->load(['dokumentasi', 'petugasUser']);

        return view('logbook.show', ['log' => $logbook]);
    }

    public function edit(Request $request, Logbook $logbook): View
    {
        $this->pastikanBolehUbah($request->user(), $logbook);

        $logbook->load('dokumentasi');

        return view('logbook.form', [
            'log' => $logbook,
            'statusOptions' => LogbookStatus::options(),
            'lokasiList' => $this->daftarLokasi(),
            'petugasList' => collect(),
            'kelolaFoto' => $request->user()->isPetugas(),
        ]);
    }

    public function update(Request $request, Logbook $logbook): RedirectResponse
    {
        $user = $request->user();
        $this->pastikanBolehUbah($user, $logbook);

        $data = $this->validasi($request, $logbook);

        $update = [
            'tanggal' => $data['tanggal'],
            'aktivitas' => $data['aktivitas'],
            'lokasi' => $data['lokasi'],
            'status' => LogbookStatus::dbValue($data['status']),
        ];

        // Foto dokumentasi hanya dikelola oleh Petugas pemilik logbook;
        // Supervisor hanya mengoreksi data kegiatan.
        $kelolaFoto = $user->isPetugas();

        $fileTersimpan = [];
        $fileDihapus = [];

        try {
            DB::transaction(function () use ($request, $logbook, $update, $data, $kelolaFoto, &$fileTersimpan, &$fileDihapus) {
                $logbook->update($update);

                if (! $kelolaFoto) {
                    return;
                }

                // Hapus foto yang dicentang
                if (! empty($data['hapus_foto'])) {
                    $foto = $logbook->dokumentasi()->whereIn('id_dokumentasi', $data['hapus_foto'])->get();
                    foreach ($foto as $f) {
                        $fileDihapus[] = $f->full_path;
                        $f->delete();
                    }
                }

                $fileTersimpan = $this->simpanFoto($request, $logbook);
            });
        } catch (\Throwable $e) {
            $this->hapusFile($fileTersimpan);
            Log::error('Gagal memperbarui logbook: '.$e->getMessage());

            return back()->withInput()->with('error', 'Data logbook gagal diperbarui. Silakan coba lagi.');
        }

        // File fisik dihapus setelah transaksi database berhasil
        $this->hapusFile($fileDihapus);

        Activity::log('Mengubah data logbook ID '.$logbook->id_logbook);

        return redirect()->route('logbook.show', $logbook)->with('success', 'Data logbook berhasil diperbarui.');
    }

    /** Hapus logbook beserta foto dokumentasinya (hanya Petugas pemilik logbook). */
    public function destroy(Request $request, Logbook $logbook): RedirectResponse
    {
        if (! $logbook->isOwnedBy($request->user())) {
            abort(403, 'Anda hanya dapat menghapus logbook milik Anda sendiri.');
        }

        $id = $logbook->id_logbook;
        $files = $logbook->dokumentasi->map->full_path->all();

        DB::transaction(function () use ($logbook) {
            $logbook->dokumentasi()->delete();
            $logbook->delete();
        });

        $this->hapusFile($files);

        Activity::log('Menghapus data logbook ID '.$id);

        return redirect()->route('logbook.index')->with('success', 'Data logbook berhasil dihapus.');
    }

    /* ==================================================================
     | Helper
     * ================================================================== */

    private function validasi(Request $request, ?Logbook $log = null): array
    {
        $maksKb = config('deliriport.upload.maks_dokumentasi_kb');
        $maksJumlah = config('deliriport.upload.maks_jumlah_foto');

        $rules = [
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'aktivitas' => ['required', 'string', 'min:5', 'max:5000'],
            'lokasi' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(LogbookStatus::keys())],
            'dokumentasi' => ['nullable', 'array', 'max:'.$maksJumlah],
            'dokumentasi.*' => ['file', 'image', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:'.$maksKb],
        ];

        if ($log) {
            $rules['hapus_foto'] = ['nullable', 'array'];
            $rules['hapus_foto.*'] = ['integer'];
        }

        return $request->validate($rules, [
            'tanggal.before_or_equal' => 'Tanggal kegiatan tidak boleh lebih dari hari ini.',
            'dokumentasi.max' => "Maksimal {$maksJumlah} foto per unggahan.",
            'dokumentasi.*.image' => 'File dokumentasi harus berupa gambar.',
            'dokumentasi.*.mimes' => 'Foto dokumentasi hanya boleh JPG, JPEG, atau PNG.',
            'dokumentasi.*.mimetypes' => 'Foto dokumentasi hanya boleh JPG, JPEG, atau PNG.',
            'dokumentasi.*.max' => 'Ukuran setiap foto maksimal '.($maksKb / 1024).' MB.',
        ], [
            'tanggal' => 'tanggal kegiatan',
            'aktivitas' => 'aktivitas',
            'lokasi' => 'lokasi',
        ]);
    }

    /** @return array<int,string> path file yang tersimpan (untuk rollback) */
    private function simpanFoto(Request $request, Logbook $log): array
    {
        $paths = [];
        $folder = config('deliriport.upload.dokumentasi');

        foreach ((array) $request->file('dokumentasi', []) as $file) {
            if (! $file || ! $file->isValid()) {
                continue;
            }
            $nama = ImageUploader::store($file, $folder, 'logbook_'.$log->id_logbook);
            $paths[] = public_path($folder.'/'.$nama);
            Dokumentasi::create(['id_logbook' => $log->id_logbook, 'nama_file' => $nama]);
        }

        return $paths;
    }

    private function hapusFile(array $paths): void
    {
        foreach ($paths as $p) {
            if (is_file($p)) {
                @unlink($p);
            }
        }
    }

    private function pastikanBolehLihat(User $user, Logbook $log): void
    {
        if ($user->isPetugas() && ! $log->isOwnedBy($user)) {
            abort(403, 'Anda hanya dapat melihat logbook milik Anda sendiri.');
        }
    }

    private function pastikanBolehUbah(User $user, Logbook $log): void
    {
        // Supervisor boleh mengoreksi semua logbook; Petugas hanya miliknya sendiri.
        if ($user->isSupervisor()) {
            return;
        }
        if ($user->isPetugas() && $log->isOwnedBy($user)) {
            return;
        }
        abort(403, 'Anda tidak memiliki hak untuk mengubah logbook ini.');
    }

    private function filter(Request $request): array
    {
        $f = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'tanggal_awal' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_awal'],
            'status' => ['nullable', Rule::in(LogbookStatus::keys())],
            'petugas' => ['nullable', 'string', 'max:150'],
        ]);

        return array_merge(
            ['cari' => null, 'tanggal_awal' => null, 'tanggal_akhir' => null, 'status' => null, 'petugas' => null],
            $f
        );
    }

    private function daftarPetugas()
    {
        return User::role('petugas')->orderBy('nama')->pluck('nama');
    }

    private function daftarLokasi()
    {
        return Logbook::query()->select('lokasi')->distinct()->orderBy('lokasi')->limit(50)->pluck('lokasi');
    }
}
