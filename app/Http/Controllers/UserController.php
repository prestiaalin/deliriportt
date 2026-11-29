<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Persetujuan pendaftaran & manajemen akun Petugas (khusus Supervisor).
 * Supervisor hanya mengelola akun berole "petugas".
 */
class UserController extends Controller
{
    /** Daftar seluruh akun Petugas. */
    public function index(Request $request): View
    {
        $f = $request->validate([
            'cari' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(User::STATUSES))],
        ]);

        $users = User::role('petugas')
            ->when($f['cari'] ?? null, function ($q, $cari) {
                $q->where(fn ($w) => $w->where('nama', 'like', "%{$cari}%")
                    ->orWhere('username', 'like', "%{$cari}%")
                    ->orWhere('email', 'like', "%{$cari}%")
                    ->orWhere('unit_kerja', 'like', "%{$cari}%"));
            })
            ->when($f['status'] ?? null, fn ($q, $s) => $q->status($s))
            ->orderByRaw("CASE WHEN LOWER(TRIM(status)) = 'menunggu' THEN 0 ELSE 1 END")
            ->orderBy('nama')
            ->paginate(10)->withQueryString();

        $jumlah = [
            'total' => User::role('petugas')->count(),
            'aktif' => User::role('petugas')->status('aktif')->count(),
            'menunggu' => User::role('petugas')->status('menunggu')->count(),
            'nonaktif' => User::role('petugas')->status('nonaktif')->count(),
        ];

        return view('users.index', compact('users', 'f', 'jumlah'));
    }

    /** Daftar Petugas yang baru mendaftar dan menunggu keputusan. */
    public function approvals(): View
    {
        $pending = User::role('petugas')->status('menunggu')
            ->orderBy('created_at')->orderBy('nama')->get();

        return view('users.approvals', compact('pending'));
    }

    public function show(User $user): View
    {
        $this->pastikanPetugas($user);

        $logbooks = $user->logbooks()->orderByDesc('tanggal')->limit(10)->get();
        $activities = $user->activityLogs()->orderByDesc('waktu')->limit(10)->get();

        return view('users.show', compact('user', 'logbooks', 'activities'));
    }

    public function edit(User $user): View
    {
        $this->pastikanPetugas($user);

        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->pastikanPetugas($user);

        $data = $this->validasi($request, $user);
        $data['role'] = 'petugas'; // Supervisor tidak dapat mengubah role

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $namaLama = $user->nama;
        $resetPassword = array_key_exists('password', $data);

        DB::transaction(function () use ($user, $data, $namaLama) {
            $user->update($data);

            // Logbook menyimpan nama petugas: ikut diperbarui bila nama berubah
            if ($namaLama !== $user->nama) {
                Logbook::where('petugas', $namaLama)->update(['petugas' => $user->nama]);
            }
        });

        Activity::log('Mengubah data akun petugas '.$user->username.($resetPassword ? ' (termasuk reset password)' : ''));

        return redirect()->route('users.index')->with('success', 'Data akun petugas berhasil diperbarui.');
    }

    /** Setujui pendaftaran, aktifkan, atau nonaktifkan akun Petugas. */
    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $this->pastikanPetugas($user);

        $data = $request->validate(['status' => ['required', Rule::in(['aktif', 'nonaktif'])]]);

        $lama = $user->statusKey();
        $user->update(['status' => $data['status']]);

        $aksi = match (true) {
            $lama === 'menunggu' && $data['status'] === 'aktif' => 'Menyetujui pendaftaran',
            $data['status'] === 'aktif' => 'Mengaktifkan akun',
            default => 'Menonaktifkan akun',
        };
        Activity::log($aksi.' petugas '.$user->username);

        return back()->with('success', $aksi.' '.$user->nama.' berhasil.');
    }

    /**
     * Tolak pendaftaran yang tidak sesuai. Hanya untuk akun berstatus "menunggu";
     * data pendaftaran dihapus sehingga pendaftar dapat mendaftar ulang dengan data yang benar.
     */
    public function reject(User $user): RedirectResponse
    {
        $this->pastikanPetugas($user);

        if ($user->statusKey() !== 'menunggu') {
            return back()->with('error', 'Hanya pendaftaran yang berstatus menunggu yang dapat ditolak. Gunakan Nonaktifkan untuk akun lain.');
        }

        $nama = $user->nama;
        $username = $user->username;

        try {
            $user->delete();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Pendaftaran gagal ditolak. Silakan coba lagi.');
        }

        Activity::log('Menolak pendaftaran petugas '.$username);

        return back()->with('success', 'Pendaftaran '.$nama.' ditolak.');
    }

    /** Supervisor hanya boleh mengelola akun Petugas. */
    private function pastikanPetugas(User $user): void
    {
        abort_unless($user->isPetugas(), 404);
    }

    private function validasi(Request $request, User $user): array
    {
        $id = $user->id_user;

        return $request->validate([
            'nama' => ['required', 'string', 'max:150', Rule::unique('users', 'nama')->ignore($id, 'id_user')],
            'username' => ['required', 'string', 'min:4', 'max:80', 'alpha_dash', Rule::unique('users', 'username')->ignore($id, 'id_user'),
                function ($attr, $value, $fail) {
                    if (User::usernameReserved($value) || mb_strtolower(trim($value)) === 'supervisor') {
                        $fail('Username tersebut tidak dapat digunakan.');
                    }
                }],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($id, 'id_user')],
            'no_hp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'unit_kerja' => ['nullable', 'string', 'max:150'],
            'status' => ['required', Rule::in(array_keys(User::STATUSES))],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.unique' => 'Nama sudah digunakan pengguna lain (nama dipakai sebagai penanda pemilik logbook).',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, + atau -.',
        ]);
    }
}
