<?php

namespace App\Http\Controllers;

use App\Http\Middleware\SesiDiam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Pendukung logout otomatis (public/js/sesi-diam.js). */
class SesiController extends Controller
{
    /**
     * Detak dari browser saat user aktif: middleware SesiDiam memperbarui cap waktu, dan token CSRF terbaru
     * dikembalikan agar form/AJAX di halaman yang lama terbuka tidak gagal 419.
     */
    public function detak()
    {
        return response()->json(['token' => csrf_token(), 'batas' => (int) config('session.batas_diam', 600)]);
    }

    /**
     * Dipanggil browser saat waktu diam habis. Dikecualikan dari CSRF karena token bisa sudah tidak berlaku;
     * akibat terburuk hanya user keluar dari sesinya sendiri.
     */
    public function habis(Request $request)
    {
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect('login')->withErrors(['email' => SesiDiam::PESAN]);
    }
}
