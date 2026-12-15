<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun ber-role "mitra" (pelanggan perusahaan) tidak boleh mengubah data stok gudang.
 *
 * Portal mitra di web teknisi hanya membaca data dan mengirim notifikasi; pencatatan barang keluar /
 * kembali dilakukan admin teknisi dengan token akun internal (admin, staff, magang, dst.).
 */
class DenyMitraWrite
{
    public function handle(Request $request, Closure $next): Response
    {
        if (strtolower((string) $request->user()?->role) === 'mitra') {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Akun mitra tidak diizinkan mengubah data gudang.',
            ], 403);
        }

        return $next($request);
    }
}
