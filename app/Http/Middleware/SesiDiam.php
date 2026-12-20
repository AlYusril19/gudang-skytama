<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Logout otomatis setelah user web diam (config session.batas_diam, bawaan 600 detik).
 *
 * Penghitung utama ada di browser (public/js/sesi-diam.js: gerak kursor, ketik, gulir, sentuh, sinkron antar-tab,
 * peringatan 30 detik). Middleware ini pengaman bila tab ditutup/komputer tidur: request berikutnya setelah
 * batas + kelonggaran ditolak. Request latar (header X-Sesi-Latar, mis. badge pesan tiap 60 detik) tidak dihitung
 * sebagai aktivitas, supaya tab yang dibiarkan terbuka tetap bisa habis.
 */
class SesiDiam
{
    public const KUNCI = 'sesi.aktif_terakhir';

    /** Kelonggaran server di atas batas: browser mengirim detak paling cepat tiap 60 detik saat ada aktivitas. */
    public const KELONGGARAN = 120;

    public const PESAN = 'Sesi berakhir karena tidak ada aktivitas. Silakan login lagi.';

    public function handle(Request $request, Closure $next): Response
    {
        $batas = (int) config('session.batas_diam', 600);
        $web = Auth::guard('web');

        if ($batas <= 0) {
            return $next($request);
        }

        // Tamu (halaman login, POST login): buang cap lama supaya login berikutnya mulai dari nol.
        if (! $web->check()) {
            $request->session()->forget(self::KUNCI);

            return $next($request);
        }

        $terakhir = (int) $request->session()->get(self::KUNCI, 0);
        if ($terakhir && time() - $terakhir > $batas + self::KELONGGARAN) {
            $web->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => self::PESAN, 'sesi_habis' => true], 401);
            }

            return redirect('login')->withErrors(['email' => self::PESAN]);
        }

        if (! $terakhir || ! $request->headers->has('X-Sesi-Latar')) {
            $request->session()->put(self::KUNCI, time());
        }

        return $next($request);
    }
}
