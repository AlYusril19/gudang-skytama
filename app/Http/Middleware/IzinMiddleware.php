<?php

namespace App\Http\Middleware;

use App\Support\HakAksesGudang;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * izin:kode1,kode2 — user harus punya SALAH SATU izin (superadmin selalu lolos).
 * Perilaku saat ditolak sama dengan RoleMiddleware: belum login → /login, tidak berhak → 403.
 * Hanya untuk rute web gudang; jangan dipasang di routes/api.php.
 */
class IzinMiddleware
{
    public function handle(Request $request, Closure $next, string ...$izin): Response
    {
        if (! auth()->check()) {
            return redirect('login');
        }

        if (HakAksesGudang::boleh(auth()->user(), ...$izin)) {
            return $next($request);
        }

        abort(403, 'Anda tidak memiliki akses ke halaman ini.');
    }
}
