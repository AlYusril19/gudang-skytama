<?php

namespace App\Http\Middleware;

use App\Support\HakAksesGudang;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Session web milik akun yang tidak boleh lagi memakai web gudang dikeluarkan:
 * akun berstatus selain "aktif" (mis. diarsipkan saat sedang login), atau role tanpa izin apa pun
 * (session lama dari celah KNOWN_ISSUES S9). Hanya untuk rute web; token API diatur middleware akun.aktif.
 */
class AkunWebAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if ($user && ! HakAksesGudang::bolehMasukWeb($user)) {
            $pesan = HakAksesGudang::akunAktif($user)
                ? 'Role Anda tidak memiliki akses ke web gudang.'
                : 'Akun Anda tidak aktif. Hubungi admin gudang.';
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('login')->withErrors(['email' => $pesan]);
        }

        return $next($request);
    }
}
