<?php

namespace App\Http\Middleware;

use App\Models\KlienFinance;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Akses API finance (v1.15): token klien aktif, IP yang diizinkan, dan HTTPS di production. */
class TokenFinance
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->headers->set('Accept', 'application/json'); // galat validasi selalu JSON 422
        if (app()->environment('production') && config('finance.wajib_https') && ! $request->secure()) {
            return response()->json(['pesan' => 'API finance hanya bisa diakses lewat HTTPS.'], 403);
        }
        $klien = KlienFinance::dariToken((string) $request->bearerToken());
        if (! $klien) {
            return response()->json(['pesan' => 'Token tidak valid atau sudah dicabut.'], 401);
        }
        if (! $klien->ipBoleh($request->ip())) {
            return response()->json(['pesan' => 'IP ' . $request->ip() . ' tidak diizinkan untuk token ini.'], 403);
        }
        $klien->forceFill(['terakhir_dipakai' => now()])->saveQuietly();
        $request->attributes->set('finance_klien', $klien);

        return $next($request);
    }
}
