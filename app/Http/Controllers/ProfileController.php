<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\User;
use App\Support\Activity;
use App\Support\ImageUploader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Profil & pengaturan akun (semua role).
 */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();

        $base = Logbook::query()->where('petugas', $user->nama);
        $statistik = [
            'total' => (clone $base)->count(),
            'selesai' => (clone $base)->statusKey('selesai')->count(),
            'proses' => (clone $base)->statusKey('proses')->count(),
        ];

        $activities = $user->activityLogs()->orderByDesc('waktu')->orderByDesc('id_activity')->limit(8)->get();

        return view('profile.show', compact('user', 'statistik', 'activities'));
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $id = $user->id_user;

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150', Rule::unique('users', 'nama')->ignore($id, 'id_user')],
            'username' => ['required', 'string', 'min:4', 'max:80', 'alpha_dash', Rule::unique('users', 'username')->ignore($id, 'id_user'),
                function ($attr, $value, $fail) use ($user) {
                    $terlarang = User::usernameReserved($value)
                        || (! $user->isSupervisor() && mb_strtolower(trim($value)) === 'supervisor');
                    if ($terlarang) {
                        $fail('Username tersebut tidak dapat digunakan.');
                    }
                }],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id, 'id_user')],
            'no_hp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'unit_kerja' => ['nullable', 'string', 'max:150'],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.config('deliriport.upload.maks_profil_kb')],
        ], [
            'nama.unique' => 'Nama sudah digunakan pengguna lain.',
            'username.unique' => 'Username sudah digunakan pengguna lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip, dan garis bawah.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, + atau -.',
            'foto.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $folder = config('deliriport.upload.profil');
        $fotoLama = $user->foto;
        $fotoBaru = null;

        if ($request->hasFile('foto')) {
            try {
                $fotoBaru = ImageUploader::store(
                    $request->file('foto'), $folder, 'profil_'.$id,
                    ['image/jpeg', 'image/png', 'image/webp']
                );
            } catch (\Throwable $e) {
                return back()->withInput()->with('error', 'Foto gagal diunggah: '.$e->getMessage());
            }
        }

        $namaLama = $user->nama;

        DB::transaction(function () use ($user, $data, $fotoBaru, $namaLama) {
            $user->fill([
                'nama' => $data['nama'],
                'username' => $data['username'],
                'email' => ($data['email'] ?? null) ?: null,
                'no_hp' => ($data['no_hp'] ?? null) ?: null,
                'unit_kerja' => ($data['unit_kerja'] ?? null) ?: null,
            ]);
            if ($fotoBaru) {
                $user->foto = $fotoBaru;
            }
            $user->save();

            // Logbook menyimpan nama petugas: pindahkan kepemilikan ke nama baru
            if ($namaLama !== $user->nama) {
                Logbook::where('petugas', $namaLama)->update(['petugas' => $user->nama]);
            }
        });

        if ($fotoBaru && $fotoLama) {
            ImageUploader::delete($folder, $fotoLama);
        }

        Activity::log('Mengubah profil pengguna');

        return redirect()->route('profile.show')->with('success', 'Profil berhasil diperbarui.');
    }

    public function destroyPhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->foto) {
            ImageUploader::delete(config('deliriport.upload.profil'), $user->foto);
            $user->update(['foto' => null]);
            Activity::log('Menghapus foto profil');
        }

        return back()->with('success', 'Foto profil berhasil dihapus.');
    }

    public function editPassword(): View
    {
        return view('profile.password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:8', 'different:password_lama', 'confirmed'],
        ], [
            'password_baru.different' => 'Password baru tidak boleh sama dengan password lama.',
            'password_baru.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password_baru.min' => 'Password baru minimal 8 karakter.',
        ], [
            'password_lama' => 'password lama',
            'password_baru' => 'password baru',
        ]);

        if (! Hash::check($request->input('password_lama'), $user->password)) {
            return back()->withErrors(['password_lama' => 'Password lama yang Anda masukkan salah.']);
        }

        $user->forceFill(['password' => Hash::make($request->input('password_baru'))])->save();

        // Keluarkan sesi di perangkat lain & perbarui sesi saat ini
        $request->session()->regenerate();

        Activity::log('Mengubah password akun');

        return redirect()->route('profile.show')->with('success', 'Password berhasil diubah.');
    }
}
