<?php

namespace App\Http\Controllers;

use App\Models\Logbook;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    /** Halaman login beserta statistik ringkas dari database. */
    public function login(): View
    {
        $info = ['petugas' => 0, 'logbook' => 0, 'selesai' => 0];

        try {
            $info['petugas'] = User::role('petugas')->status('aktif')->count();
            $info['logbook'] = Logbook::count();
            $info['selesai'] = Logbook::statusKey('selesai')->count();
        } catch (\Throwable $e) {
            report($e); // database belum siap: tampilkan 0
        }

        return view('auth.login', compact('info'));
    }

    /** Proses login dengan pembatasan percobaan (5x per menit). */
    public function authenticate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:80'],
            'password' => ['required', 'string'],
        ], [], ['username' => 'username', 'password' => 'password']);

        $kunci = Str::lower($data['username']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, 5)) {
            $detik = RateLimiter::availableIn($kunci);

            return back()->withInput($request->only('username'))
                ->with('error', "Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik.");
        }

        // Identitas "admin" sudah tidak dikenal: tidak dapat login sebagai siapa pun.
        if (User::usernameReserved($data['username'])) {
            RateLimiter::hit($kunci, 60);

            return back()->withInput($request->only('username'))
                ->with('error', 'Username atau password salah.');
        }

        $user = User::where('username', trim($data['username']))->first();

        try {
            $cocok = $user && Hash::check($data['password'], $user->password);
        } catch (\RuntimeException $e) {
            $cocok = false; // format hash tidak dikenali
        }

        if (! $cocok) {
            RateLimiter::hit($kunci, 60);

            return back()->withInput($request->only('username'))
                ->with('error', 'Username atau password salah.');
        }

        $pesanStatus = match ($user->statusKey()) {
            'aktif' => null,
            'menunggu' => 'Akun Anda masih menunggu persetujuan Supervisor.',
            'nonaktif' => 'Akun Anda tidak aktif. Silakan hubungi Supervisor.',
            default => 'Status akun tidak valid. Silakan hubungi Supervisor.',
        };
        if ($pesanStatus) {
            return back()->withInput($request->only('username'))->with('error', $pesanStatus);
        }

        if (! array_key_exists($user->roleKey(), User::ROLES)) {
            return back()->with('error', 'Role pengguna tidak dikenali. Silakan hubungi Supervisor.');
        }

        // Password lama yang belum memakai bcrypt/argon akan di-hash ulang.
        if (Hash::needsRehash($user->password)) {
            $user->forceFill(['password' => Hash::make($data['password'])])->save();
        }

        RateLimiter::clear($kunci);

        $ingat = $request->boolean('remember') && User::hasRememberColumn();
        Auth::login($user, $ingat);
        $request->session()->regenerate();

        Activity::log('Login ke sistem sebagai '.$user->roleKey(), $user->id_user);

        return redirect()->intended(route('dashboard'))
            ->with('success', 'Selamat datang, '.$user->nama.'.');
    }

    public function register(): View
    {
        return view('auth.register');
    }

    /** Pendaftaran petugas baru (status menunggu persetujuan Supervisor). */
    public function storeRegister(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150', Rule::unique('users', 'nama')],
            'username' => ['required', 'string', 'min:4', 'max:80', 'alpha_dash', Rule::unique('users', 'username'),
                function ($attr, $value, $fail) {
                    if (User::usernameReserved($value) || mb_strtolower(trim($value)) === 'supervisor') {
                        $fail('Username tersebut tidak dapat digunakan.');
                    }
                }],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
            'no_hp' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'unit_kerja' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'nama.unique' => 'Nama sudah terdaftar. Gunakan nama lengkap yang berbeda.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, + atau -.',
        ]);

        $user = User::create([
            ...$data,
            'password' => Hash::make($data['password']),
            'role' => 'petugas',
            'status' => 'menunggu',
        ]);

        Activity::log('Mendaftar sebagai petugas baru ('.$user->username.')', $user->id_user);

        return redirect()->route('login')
            ->with('success', 'Pendaftaran berhasil. Akun Anda menunggu persetujuan Supervisor.');
    }

    public function logout(Request $request): RedirectResponse
    {
        if (Auth::check()) {
            Activity::log('Logout dari sistem');
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda berhasil keluar dari sistem.');
    }
}
