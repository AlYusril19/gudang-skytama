<?php

namespace App\Http\Middleware;

use App\Support\HakAksesGudang;
use App\Support\ResetPassword;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session web milik akun yang tidak boleh lagi memakai web gudang dikeluarkan:
 * akun berstatus selain "aktif" (mis. diarsipkan saat sedang login), atau role tanpa izin apa pun
 * (session lama dari celah KNOWN_ISSUES S9), atau password yang direset superadmin setelah login (v1.16.5). Hanya untuk rute web; token API diatur middleware akun.aktif.
 */
class AkunWebAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        $reset = $user ? ResetPassword::terakhir($user->id) : null;

        if ($user && ResetPassword::sesiUsang('web', $reset)) {
            return $this->keluarkan($request, 'Password akun ini sudah direset. Login lagi dengan password baru dari superadmin.');
        }

        if ($user && ! HakAksesGudang::bolehMasukWeb($user)) {
            $pesan = HakAksesGudang::akunAktif($user)
                ? 'Role Anda tidak memiliki akses ke web gudang.'
                : 'Akun Anda tidak aktif. Hubungi admin gudang.';

            return $this->keluarkan($request, $pesan);
        }

        // Masih memakai password sementara: hanya boleh ke profil sampai membuat password sendiri. AJAX dibiarkan supaya
        // lonceng, detak sesi, dan sejenisnya di halaman profil tidak error.
        if ($reset && ! $reset->diganti_pada && ! $request->expectsJson() && ! $request->ajax() && ! $request->routeIs('profil.*', 'sesi.*')) {
            return redirect()->route('profil.edit', ['menu' => 'security']);
        }

        return $next($request);
    }

    private function keluarkan(Request $request, string $pesan): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('login')->withErrors(['email' => $pesan]);
    }
}
