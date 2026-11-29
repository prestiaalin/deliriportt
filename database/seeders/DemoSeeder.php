<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Akun contoh untuk PENGUJIAN (tidak dijalankan otomatis).
 * Jalankan manual: php artisan db:seed --class=DemoSeeder
 * Hanya membuat akun yang username-nya belum ada.
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $akun = [
            ['nama' => 'Supervisor Uji', 'username' => 'supervisor', 'role' => 'supervisor', 'email' => 'supervisor@deliriport.local'],
            ['nama' => 'Petugas Uji', 'username' => 'petugas', 'role' => 'petugas', 'email' => 'petugas@deliriport.local'],
        ];

        foreach ($akun as $a) {
            // Sistem hanya mengizinkan satu Supervisor.
            if ($a['role'] === 'supervisor' && User::role('supervisor')->exists()) {
                continue;
            }
            if (User::where('username', $a['username'])->orWhere('nama', $a['nama'])->exists()) {
                continue;
            }
            User::create($a + [
                'password' => Hash::make('Password123'),
                'status' => 'aktif',
                'unit_kerja' => 'Unit Airport Technical',
            ]);
            $this->command?->info("Akun {$a['username']} dibuat (password: Password123)");
        }
    }
}
