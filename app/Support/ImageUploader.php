<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Penyimpanan file gambar yang aman ke folder public/uploads.
 *
 * - Ekstensi ditentukan dari MIME asli file (bukan dari nama file pengguna).
 * - Nama file dibuat acak sehingga tidak bisa ditebak / menimpa file lain.
 * - Isi file diverifikasi sebagai gambar dengan getimagesize().
 */
class ImageUploader
{
    public const MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * @param  string  $folder  relatif terhadap public/, mis. "uploads/dokumentasi"
     * @param  string  $prefix  awalan nama file, mis. "logbook_12"
     * @return string nama file yang tersimpan
     */
    public static function store(UploadedFile $file, string $folder, string $prefix, array $allowedMime = ['image/jpeg', 'image/png']): string
    {
        $mime = $file->getMimeType();

        if (! in_array($mime, $allowedMime, true) || ! isset(self::MIME_EXT[$mime])) {
            throw new RuntimeException('Format file tidak diizinkan.');
        }

        if (@getimagesize($file->getRealPath()) === false) {
            throw new RuntimeException('File bukan gambar yang valid.');
        }

        $tujuan = public_path($folder);
        if (! is_dir($tujuan) && ! mkdir($tujuan, 0755, true) && ! is_dir($tujuan)) {
            throw new RuntimeException('Folder upload tidak dapat dibuat.');
        }

        $nama = $prefix.'_'.now()->format('YmdHis').'_'.Str::lower(Str::random(12)).'.'.self::MIME_EXT[$mime];

        $file->move($tujuan, $nama);

        return $nama;
    }

    public static function delete(string $folder, ?string $nama): void
    {
        if (! $nama) {
            return;
        }

        $path = public_path($folder.'/'.basename($nama));
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Data URI base64 untuk disisipkan ke PDF (Dompdf).
     * Jika $maxPx diisi dan ekstensi GD aktif, gambar diperkecil agar PDF ringan.
     */
    public static function base64(string $path, ?int $maxPx = null): ?string
    {
        if (! is_file($path)) {
            return null;
        }
        $info = @getimagesize($path);
        if (! $info || ! in_array($info['mime'], ['image/jpeg', 'image/png'], true)) {
            return null;
        }

        if ($maxPx && function_exists('imagecreatefromstring') && max($info[0], $info[1]) > $maxPx) {
            $kecil = self::resize($path, $info, $maxPx);
            if ($kecil !== null) {
                return 'data:image/jpeg;base64,'.base64_encode($kecil);
            }
        }

        $bin = @file_get_contents($path);

        return $bin === false ? null : 'data:'.$info['mime'].';base64,'.base64_encode($bin);
    }

    private static function resize(string $path, array $info, int $maxPx): ?string
    {
        $src = @imagecreatefromstring((string) @file_get_contents($path));
        if (! $src) {
            return null;
        }
        $skala = $maxPx / max($info[0], $info[1]);
        $w = max(1, (int) round($info[0] * $skala));
        $h = max(1, (int) round($info[1] * $skala));
        $dst = imagecreatetruecolor($w, $h);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255)); // latar putih untuk PNG transparan
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);
        ob_start();
        imagejpeg($dst, null, 82);
        $hasil = ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return $hasil ?: null;
    }
}
