<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Struktur tabel utama Deliriport
|--------------------------------------------------------------------------
| Nama tabel dan kolom mengikuti database PHP Native (db_deliriport):
|   users(id_user, nama, username, password, role, status, email, no_hp, unit_kerja, foto, created_at)
|   logbook(id_logbook, tanggal, aktivitas, lokasi, petugas, status)
|   dokumentasi(id_dokumentasi, id_logbook, nama_file)
|   activity_logs(id_activity, id_user, aktivitas, waktu)
|
| AMAN untuk database lama: setiap tabel hanya dibuat jika BELUM ada,
| sehingga tabel dan data lama tidak disentuh.
*/
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $t) {
                $t->id('id_user');
                $t->string('nama', 150);
                $t->string('username', 80)->unique();
                $t->string('password');
                $t->string('role', 30)->default('petugas');
                $t->string('status', 30)->default('menunggu');
                $t->string('email', 150)->nullable()->unique();
                $t->string('no_hp', 30)->nullable();
                $t->string('unit_kerja', 150)->nullable();
                $t->string('foto')->nullable();
                $t->rememberToken();
                $t->timestamp('created_at')->nullable()->useCurrent();
            });
        }

        if (! Schema::hasTable('logbook')) {
            Schema::create('logbook', function (Blueprint $t) {
                $t->id('id_logbook');
                $t->date('tanggal');
                $t->text('aktivitas');
                $t->string('lokasi', 255);
                $t->string('petugas', 150)->index();
                $t->string('status', 30)->default('Pending');
                $t->index('tanggal');
            });
        }

        if (! Schema::hasTable('dokumentasi')) {
            Schema::create('dokumentasi', function (Blueprint $t) {
                $t->id('id_dokumentasi');
                $t->unsignedBigInteger('id_logbook');
                $t->string('nama_file');
                $t->foreign('id_logbook')->references('id_logbook')->on('logbook')->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable('activity_logs')) {
            Schema::create('activity_logs', function (Blueprint $t) {
                $t->id('id_activity');
                $t->unsignedBigInteger('id_user')->nullable();
                $t->text('aktivitas');
                $t->timestamp('waktu')->useCurrent();
                $t->foreign('id_user')->references('id_user')->on('users')->nullOnDelete();
            });
        }
    }

    /**
     * Sengaja dikosongkan: rollback TIDAK menghapus tabel agar data
     * logbook dan pengguna lama tidak hilang. Hapus tabel secara manual
     * melalui phpMyAdmin bila benar-benar diperlukan (setelah backup).
     */
    public function down(): void
    {
        //
    }
};
