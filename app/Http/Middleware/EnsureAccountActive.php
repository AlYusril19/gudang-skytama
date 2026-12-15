<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Token milik akun yang tidak aktif (mis. status "arsip") ditolak di semua API ber-token.
 *
 * Dulu akun yang dinonaktifkan di gudang tetap bisa memakai token lama, bahkan login ulang lewat
 * POST /api/login, lalu mengubah stok. Teknisi & billing sudah menolak akun nonaktif di sisi mereka,
 * jadi untuk akun aktif tidak ada yang berubah. Status kosong tidak diblokir (perilaku lama).
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $status = strtolower(trim((string) $request->user()?->status));

        if ($status !== '' && $status !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Akun tidak aktif.',
            ], 401);
        }

        return $next($request);
    }
}
