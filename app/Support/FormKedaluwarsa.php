<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Pengganti halaman "419 Page Expired" untuk kiriman form (token CSRF kedaluwarsa).
 *
 * Halaman 419 bawaan adalah hasil POST, jadi Refresh mengirim ulang token lama dan 419 muncul terus.
 * Di sini dialihkan ke halaman GET. Form tidak diproses; user mengirim ulang sendiri.
 * AJAX/fetch tetap menerima 419 (ditangani public/js/sesi-diam.js).
 */
class FormKedaluwarsa
{
    private const RAHASIA = ['_token', '_method', 'password', 'password_confirmation', 'password_lama', 'current_password'];

    public const PESAN_LOGIN = 'Sesi sudah berakhir. Silakan login lagi.';

    public const PESAN_ULANG = 'Halaman sudah kedaluwarsa, data belum tersimpan. Periksa isian lalu kirim ulang.';

    public static function alihkan(HttpException $e, Request $request): ?RedirectResponse
    {
        if ($e->getStatusCode() !== 419 || ! self::navigasi($request)) {
            return null;
        }

        $asal = self::halamanAsal($request);

        // Katalog bersifat publik: tamu pun kembali ke halaman asalnya, bukan ke login panel.
        if ($request->routeIs('katalog.*')) {
            return redirect()->to($asal ?? route('katalog.index'))
                ->withInput($request->except(self::RAHASIA))->with('error', self::PESAN_ULANG);
        }

        if (! Auth::guard('web')->check()) {
            if ($asal && ! in_array(rtrim($asal, '/'), [rtrim(url('/'), '/'), route('login')], true)) {
                $request->session()->put('url.intended', $asal);
            }

            return redirect()->route('login')->withInput($request->only('email'))
                ->withErrors(['email' => self::PESAN_LOGIN]);
        }

        // Halaman login mengarahkan user yang sudah login ke dashboard-nya.
        return redirect()->to($asal ?? route('login'))
            ->withInput($request->except(self::RAHASIA))->with('error', self::PESAN_ULANG);
    }

    /** Form biasa dari browser. fetch() tanpa header Accept tidak dikenali expectsJson(), jadi diperiksa sendiri. */
    private static function navigasi(Request $request): bool
    {
        return ! $request->ajax() && ! $request->expectsJson()
            && str_contains((string) $request->header('Accept'), 'text/html')
            && $request->header('Sec-Fetch-Mode', 'navigate') === 'navigate';
    }

    /** Halaman GET tempat form dibuka, hanya bila masih di web ini. */
    private static function halamanAsal(Request $request): ?string
    {
        $asal = (string) $request->headers->get('referer');

        return $asal !== '' && str_starts_with($asal, $request->getSchemeAndHttpHost() . '/') ? $asal : null;
    }
}
