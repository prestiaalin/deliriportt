<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\User;
use App\Support\Activity;
use App\Support\ImageUploader;
use App\Support\LogbookStatus;
use App\Support\Tanggal;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laporan logbook dan cetak/unduh PDF (Supervisor).
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $f = $this->filter($request);
        $logs = $this->query($f)->get();

        return view('reports.index', [
            'filter' => $f,
            'logs' => $logs,
            'ringkasan' => $this->ringkasan($logs),
            'petugasList' => User::role('petugas')->orderBy('nama')->pluck('nama'),
            'statusOptions' => LogbookStatus::options(),
            'periode' => $this->periode($f),
        ]);
    }

    /**
     * Halaman pratinjau: PDF ditampilkan di dalam halaman dengan tombol Unduh & Cetak di bagian atas.
     */
    public function preview(Request $request): View
    {
        $f = $this->filter($request);
        $q = array_filter([
            'tanggal_awal' => $f['tanggal_awal'],
            'tanggal_akhir' => $f['tanggal_akhir'],
            'petugas' => $f['petugas'],
            'status' => $f['status'],
            'foto' => $f['foto'] ? '1' : '0',
        ], fn ($v) => $v !== null && $v !== '');

        return view('reports.preview', [
            'periode' => $this->periode($f),
            'src' => route('reports.pdf', $q + ['mode' => 'cetak']).'#view=FitH',
            'unduh' => route('reports.pdf', $q + ['mode' => 'unduh']),
            'kembali' => route('reports.index', $q),
        ]);
    }

    /** ?mode=cetak (tampil di browser) | ?mode=unduh (download file). */
    public function pdf(Request $request): Response
    {
        if (! class_exists(Dompdf::class)) {
            abort(500, 'Library PDF belum terpasang. Jalankan: composer require dompdf/dompdf');
        }

        @set_time_limit(180);
        @ini_set('memory_limit', '512M');

        $f = $this->filter($request);
        $logs = $this->query($f)->get();
        $user = $request->user();

        // Sisipkan logo dan foto sebagai base64 agar PASTI tampil di PDF
        $logo = ImageUploader::base64(public_path(config('deliriport.logo')));
        $fotoPerLog = [];
        foreach ($logs as $log) {
            $fotoPerLog[$log->id_logbook] = $this->fotoPdf($log);
        }

        $html = view('reports.pdf', [
            'logs' => $logs,
            'filter' => $f,
            'ringkasan' => $this->ringkasan($logs),
            'periode' => $this->periode($f),
            'logo' => $logo,
            'fotoPerLog' => $fotoPerLog,
            'instansi' => config('deliriport.instansi'),
            'pencetak' => $user,
            'tanggalCetak' => Tanggal::indo(now(), true),
        ])->render();

        $options = new Options;
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'times');
        $options->set('chroot', public_path());

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        // Footer setiap halaman: tanggal cetak & nomor halaman
        $teksTanggal = 'Dicetak: '.Tanggal::indo(now(), true).' oleh '.$user->nama;
        $canvas = $dompdf->getCanvas();
        $canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($teksTanggal) {
            $font = $fontMetrics->getFont('times', 'normal');
            $w = $canvas->get_width();
            $h = $canvas->get_height();
            $warna = [0.28, 0.33, 0.41];
            $canvas->line(38, $h - 43, $w - 38, $h - 43, $warna, 0.5);
            $canvas->text(38, $h - 35, 'DOKUMEN INTERNAL - DELIRIPORT  |  '.$teksTanggal, $font, 8, $warna);
            $kanan = 'Halaman '.$pageNumber.' dari '.$pageCount;
            $canvas->text($w - 38 - $fontMetrics->getTextWidth($kanan, $font, 8), $h - 35, $kanan, $font, 8, $warna);
        });

        $nama = 'Laporan_Logbook_'.$f['tanggal_awal'].'_sd_'.$f['tanggal_akhir'].'.pdf';
        $unduh = $request->query('mode') === 'unduh';

        Activity::log(($unduh ? 'Mengunduh' : 'Mencetak').' laporan logbook periode '.$this->periode($f));

        return response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($unduh ? 'attachment' : 'inline').'; filename="'.$nama.'"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /* ==================================================================
     | Helper
     * ================================================================== */

    private function filter(Request $request): array
    {
        $f = $request->validate([
            'tanggal_awal' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_awal'],
            'petugas' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(LogbookStatus::keys())],
            'foto' => ['nullable', 'in:0,1'],
        ], [
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);

        return [
            'tanggal_awal' => $f['tanggal_awal'] ?? now()->startOfMonth()->toDateString(),
            'tanggal_akhir' => $f['tanggal_akhir'] ?? now()->toDateString(),
            'petugas' => $f['petugas'] ?? null,
            'status' => $f['status'] ?? null,
            'foto' => ($f['foto'] ?? '1') === '1',
        ];
    }

    private function query(array $f)
    {
        return Logbook::query()
            ->filter($f)
            ->with('dokumentasi')
            ->orderBy('tanggal')->orderBy('id_logbook');
    }

    private function ringkasan(Collection $logs): array
    {
        $r = ['total' => $logs->count(), 'selesai' => 0, 'proses' => 0, 'pending' => 0, 'petugas' => $logs->pluck('petugas')->unique()->count()];
        foreach ($logs as $l) {
            $k = LogbookStatus::key($l->status);
            if (isset($r[$k])) {
                $r[$k]++;
            }
        }

        return $r;
    }

    private function periode(array $f): string
    {
        $teks = Tanggal::indo($f['tanggal_awal']).' s.d. '.Tanggal::indo($f['tanggal_akhir']);
        $tambahan = [];
        if ($f['petugas']) {
            $tambahan[] = 'Petugas: '.$f['petugas'];
        }
        if ($f['status']) {
            $tambahan[] = 'Status: '.LogbookStatus::label($f['status']);
        }

        return $tambahan ? $teks.' ('.implode(', ', $tambahan).')' : $teks;
    }

    /** Foto dokumentasi berukuran kecil (maks 4 per logbook) untuk tabel PDF. */
    private function fotoPdf(Logbook $log): array
    {
        $hasil = [];
        foreach ($log->dokumentasi->take(4) as $d) {
            $path = $d->full_path;
            $data = ImageUploader::base64($path, 360); // diperkecil agar PDF ringan
            if (! $data) {
                continue;
            }
            [$w, $h] = @getimagesize($path) ?: [1, 1];
            $skala = min(60 / max($w, 1), 76 / max($h, 1));
            $hasil[] = ['src' => $data, 'w' => round($w * $skala, 1), 'h' => round($h * $skala, 1)];
        }

        return $hasil;
    }
}
