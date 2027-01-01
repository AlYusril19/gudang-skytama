<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to your application's "home" route.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // v1.15 API finance: hitungan per token, bukan per IP
        RateLimiter::for('finance', fn (Request $request) => Limit::perMinute(config('finance.batas_per_menit', 120))
            ->by('finance|' . ($request->attributes->get('finance_klien')?->id ?? $request->ip())));

        // v1.9 katalog online: limiter bernama supaya hitungan tiap aksi terpisah
        // (throttle:x,y tanpa nama memakai satu hitungan per IP untuk semua rute).
        foreach ([
            'katalog-keranjang' => [60, 1],  // tambah ke keranjang
            'katalog-checkout' => [5, 10],   // buat order
            'katalog-lacak' => [10, 1],      // cari order (kode + HP)
            'katalog-bukti' => [10, 10],     // upload bukti transfer
            'katalog-masuk' => [10, 1],      // login mitra
        ] as $nama => [$maks, $menit]) {
            RateLimiter::for($nama, fn (Request $request) => Limit::perMinutes($menit, $maks)->by($nama . '|' . $request->ip()));
        }

        // v1.16.3 kotak cari panel: hitungan sendiri per user, supaya mengetik cari tidak menghabiskan jatah kirim komentar/pesan
        RateLimiter::for('cari-panel', fn (Request $request) => Limit::perMinute(240)->by('cari-panel|' . ($request->user()?->id ?: $request->ip())));

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
