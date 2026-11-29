<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Melengkapi kolom yang dibutuhkan Laravel pada database lama
|--------------------------------------------------------------------------
| Hanya MENAMBAH kolom yang belum ada (tidak mengubah/menghapus kolom lama):
| - users.foto           : foto profil (dipakai halaman profil PHP Native)
| - users.remember_token : fitur "Ingat saya" pada login Laravel
| - users.created_at     : tanggal pendaftaran
*/
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $t) {
            if (! Schema::hasColumn('users', 'foto')) {
                $t->string('foto')->nullable();
            }
            if (! Schema::hasColumn('users', 'remember_token')) {
                $t->rememberToken();
            }
            if (! Schema::hasColumn('users', 'created_at')) {
                $t->timestamp('created_at')->nullable()->useCurrent();
            }
        });
    }

    public function down(): void
    {
        // Hanya remember_token yang aman dihapus; kolom lain bisa berisi data.
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'remember_token')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('remember_token'));
        }
    }
};
