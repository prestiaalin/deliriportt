<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan pengguna sudah login DAN akunnya masih aktif.
 * Jika akun dinonaktifkan Supervisor saat sedang login, sesi langsung diakhiri.
 */
class EnsureUserIsLoggedIn
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->guest(route('login'))
                ->with('error', 'Silakan login terlebih dahulu.');
        }

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('error', 'Akun Anda tidak aktif. Silakan hubungi Supervisor.');
        }

        return $next($request);
    }
}
