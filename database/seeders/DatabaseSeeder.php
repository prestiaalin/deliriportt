<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder AMAN untuk database lama:
 * hanya membuat akun Supervisor bila BELUM ada supervisor sama sekali.
 * Tidak menghapus atau mengubah data yang sudah ada.
 *
 * Jalankan: php artisan db:seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (User::role('supervisor')->exists() || User::where('username', 'supervisor')->exists()) {
            $this->command?->info('Akun supervisor sudah ada, seeder dilewati.');

            return;
        }

        User::create([
            'nama' => 'Supervisor Utama',
            'username' => 'supervisor',
            'password' => Hash::make('Supervisor12345'),
            'role' => 'supervisor',
            'status' => 'aktif',
            'email' => 'supervisor@deliriport.local',
            'no_hp' => null,
            'unit_kerja' => 'Unit Airport Technical',
        ]);

        $this->command?->warn('Akun supervisor dibuat -> username: supervisor | password: Supervisor12345 (segera ganti!)');
    }
}
