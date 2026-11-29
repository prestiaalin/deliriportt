<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Hanya satu Supervisor, dan identitas "admin" tidak lagi dikenal
|--------------------------------------------------------------------------
| 1. Bila ada lebih dari satu supervisor, yang TERTUA (id_user terkecil)
|    dipertahankan. Sisanya dijadikan petugas berstatus nonaktif (data tidak dihapus).
| 2. Akun supervisor yang masih berusername "admin" diganti menjadi "supervisor"
|    (atau "supervisor_utama" bila sudah dipakai), dan nama "Administrator"
|    menjadi "Supervisor", agar tidak ada lagi login atas nama admin.
| 3. Sisa akun berole "admin" (bila ada) dinonaktifkan.
| Logbook memakai kolom nama petugas, sehingga nama supervisor yang diganti
| tidak memengaruhi data logbook petugas.
*/
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $role = fn () => DB::table('users')->whereRaw('LOWER(TRIM(role)) = ?', ['supervisor']);

        // 1. Hanya satu supervisor
        $supervisors = $role()->orderBy('id_user')->get(['id_user']);
        $utama = $supervisors->first();

        foreach ($supervisors->skip(1) as $lebih) {
            DB::table('users')->where('id_user', $lebih->id_user)
                ->update(['role' => 'petugas', 'status' => 'nonaktif']);
        }

        // 2. Ganti identitas "admin" pada supervisor yang tersisa
        if ($utama) {
            $akun = DB::table('users')->where('id_user', $utama->id_user)->first();

            if (in_array(mb_strtolower(trim($akun->username)), ['admin', 'administrator'], true)) {
                $dipakai = fn (string $u) => DB::table('users')
                    ->where('username', $u)->where('id_user', '!=', $utama->id_user)->exists();

                $baru = ! $dipakai('supervisor') ? 'supervisor' : 'supervisor_utama';

                DB::table('users')->where('id_user', $utama->id_user)->update(['username' => $baru]);
            }

            if (mb_strtolower(trim($akun->nama)) === 'administrator'
                && ! DB::table('users')->where('nama', 'Supervisor')->where('id_user', '!=', $utama->id_user)->exists()) {
                DB::table('users')->where('id_user', $utama->id_user)->update(['nama' => 'Supervisor']);
            }
        }

        // 3. Sisa role admin dinonaktifkan
        DB::table('users')->whereRaw('LOWER(TRIM(role)) = ?', ['admin'])->update(['status' => 'nonaktif']);
    }

    public function down(): void
    {
        // Tidak dapat dibalik.
    }
};
