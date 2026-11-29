<?php

namespace App\Support;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Pencatatan aktivitas pengguna ke tabel activity_logs.
 * Kegagalan pencatatan tidak menghentikan proses utama (sama seperti PHP Native).
 */
class Activity
{
    public static function log(string $aktivitas, ?int $idUser = null): void
    {
        try {
            ActivityLog::create([
                'id_user' => $idUser ?? Auth::id(),
                'aktivitas' => mb_substr($aktivitas, 0, 1000),
                'waktu' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal mencatat aktivitas: '.$e->getMessage());
        }
    }
}
