<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Sistem kini hanya memiliki 2 role: petugas dan supervisor
|--------------------------------------------------------------------------
| Akun lama berole "admin" diubah menjadi "supervisor" agar tetap dapat login
| dan mengelola akun petugas. Tidak ada data lain yang diubah atau dihapus.
*/
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        DB::table('users')
            ->whereRaw('LOWER(TRIM(role)) = ?', ['admin'])
            ->update(['role' => 'supervisor']);
    }

    public function down(): void
    {
        // Tidak dapat dibalik: akun yang semula admin tidak lagi dapat dibedakan dari supervisor.
    }
};
