<?php

namespace App\Providers;

use App\Support\HakAksesGudang;
use Illuminate\Support\Facades\Gate;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        //
    ];

    public function register(): void
    {
        parent::register();
        // Satu instance per aplikasi/request: peta izin dibaca sekali dari DB.
        $this->app->singleton(HakAksesGudang::class);
    }

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        // Izin web gudang dipakai di Blade lewat @can('barang.lihat').
        // Hanya kode yang ada di katalog HakAksesGudang yang dijawab; ability lain tidak terpengaruh.
        Gate::before(function ($user, string $ability) {
            return HakAksesGudang::dikenal($ability) ? HakAksesGudang::boleh($user, $ability) : null;
        });
    }
}
